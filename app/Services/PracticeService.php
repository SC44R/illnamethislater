<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\PracticeRun;
use App\Models\TaskSession;
use App\Models\User;
use App\Support\Balance;
use App\Support\PracticeMath;
use Illuminate\Support\Facades\DB;

/** Club practice: a short run of one minigame in a free-time block. A medal gives skill points. Capped per day. */
class PracticeService
{
    public const CLUBS = ['beat_click', 'focus_tuner', 'memory_match'];

    public function __construct(private PlannerService $planner, private MinigameFactory $factory)
    {
    }

    private function runsToday(User $user): int
    {
        return PracticeRun::where('user_id', $user->id)->whereDate('game_date', $this->planner->gameDate($user)->toDateString())->count();
    }

    public function start(User $user, string $minigame): array
    {
        if (!in_array($minigame, self::CLUBS, true)) {
            throw new GameRuleException('bad_club');
        }
        if ((int) $user->level < (int) Balance::get('practice.min_level', 2)) {
            throw new GameRuleException('area_locked');
        }
        if (TaskSession::where('user_id', $user->id)->whereIn('state', ['prep', 'playing'])->exists()) {
            throw new GameRuleException('session_already_active');
        }

        return DB::transaction(function () use ($user, $minigame) {
            User::whereKey($user->id)->lockForUpdate()->first();        // one start at a time, so the cap holds
            if ($this->runsToday($user) >= (int) Balance::get('practice.runs_per_day', 2)) {
                throw new GameRuleException('practice_cap');
            }
            $block = $this->planner->today($user)->blocks->where('kind', 'free')->where('used', false)->first();
            if (!$block) {
                throw new GameRuleException('no_free_block');
            }
            $block->update(['used' => true]);
            $run = PracticeRun::create([
                'user_id' => $user->id, 'game_date' => $this->planner->gameDate($user)->toDateString(),
                'minigame' => $minigame, 'seed' => random_int(1, 2147483647), 'started_at' => now(),
            ]);

            return [
                'run_id' => $run->id, 'seconds' => (int) Balance::get('practice.seconds', 30),
                'config' => $this->factory->practice($minigame, (int) $run->seed),
            ];
        });
    }

    /** $results is what the minigame reported during the run. The server works out the score and the medal. */
    public function finish(User $user, int $runId, array $results): array
    {
        return DB::transaction(function () use ($user, $runId, $results) {
            $run = PracticeRun::where('user_id', $user->id)->lockForUpdate()->find($runId);
            if (!$run || $run->finished_at) {
                throw new GameRuleException('practice_not_running');
            }
            $limit = (int) Balance::get('practice.seconds', 30) + (int) Balance::get('practice.grace_seconds', 20);
            if ($run->started_at->copy()->addSeconds($limit)->isPast()) {
                throw new GameRuleException('practice_expired');
            }

            $score = PracticeMath::score($run->minigame, $results,
                (int) Balance::get('beat_click.perfect', 10), (int) Balance::get('beat_click.good', 6));
            // never more than the run can hold
            $score = min($score, ['beat_click' => 600, 'focus_tuner' => 5, 'memory_match' => 8][$run->minigame]);
            $medal = PracticeMath::medal($score, $this->thresholds($run->minigame));
            $points = $medal ? (int) Balance::get("practice.skill_points.$medal") : 0;

            $run->update(['score' => $score, 'medal' => $medal, 'points_awarded' => $points, 'finished_at' => now()]);
            if ($points) {
                User::whereKey($user->id)->increment('skill_points', $points);
            }

            return ['score' => $score, 'medal' => $medal, 'skill_points' => $points];
        });
    }

    private function thresholds(string $minigame): array
    {
        return [
            'bronze' => (int) Balance::get("practice.$minigame.bronze"),
            'silver' => (int) Balance::get("practice.$minigame.silver"),
            'gold' => (int) Balance::get("practice.$minigame.gold"),
        ];
    }

    public function state(User $user): array
    {
        $min = (int) Balance::get('practice.min_level', 2);

        return [
            'unlocked' => (int) $user->level >= $min, 'min_level' => $min,
            'runs_left' => max(0, (int) Balance::get('practice.runs_per_day', 2) - $this->runsToday($user)),
            'seconds' => (int) Balance::get('practice.seconds', 30),
            'clubs' => array_map(fn ($c) => [
                'minigame' => $c, 'thresholds' => $this->thresholds($c),
                'best' => (int) PracticeRun::where('user_id', $user->id)->where('minigame', $c)->max('score'),
            ], self::CLUBS),
        ];
    }
}
