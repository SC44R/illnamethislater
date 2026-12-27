<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Cause;
use App\Models\TaskSession;
use App\Models\TimeBlock;
use App\Models\User;
use App\Support\Balance;
use App\Support\BeatClickRules;
use App\Support\Complication;
use App\Support\FocusTunerRules;
use App\Support\MemoryMatchRules;
use App\Support\Rewards;
use Illuminate\Support\Facades\DB;

/** Creates sessions, applies round results and finishes sessions. */
class MinigameService
{
    public function __construct(private PlannerService $planner, private RewardService $rewards, private DenService $den)
    {
    }

    /** Starts a session for the task in block $blockIndex of today's plan (state "prep"). */
    public function startSession(User $user, int $blockIndex): TaskSession
    {
        if (TaskSession::where('user_id', $user->id)->whereIn('state', ['prep', 'playing'])->exists()) {
            throw new GameRuleException('session_already_active');
        }

        $plan = $this->planner->today($user);
        $block = $plan->blocks->firstWhere('block_index', $blockIndex);
        if (!$block || $block->kind !== 'task' || !$block->task) {
            throw new GameRuleException('block_has_no_task');
        }
        if ($block->used) {
            throw new GameRuleException('block_used');
        }
        if (!in_array($block->task->status, ['open', 'pending', 'overdue'], true)) {
            throw new GameRuleException('task_not_available');
        }

        $date = $this->planner->gameDate($user)->toDateString();
        $complication = Complication::pick($user->id, $block->task->id, $date, (int) Balance::get('complication.chance', 25),
            Cause::where('id', '!=', $block->task->cause_id)->orderBy('id')->pluck('id')->all());

        return TaskSession::create([
            'complication_cause_id' => $complication,
            'user_id' => $user->id,
            'task_id' => $block->task->id,
            'time_block_id' => $block->id,
            'minigame' => $block->task->minigame,
            'seed' => random_int(1, 2147483647),
            'game_date' => $date,
            'block_index' => $blockIndex,
            'state' => 'prep',
        ]);
    }

    /**
     * One result from the browser. Each minigame has its own words:
     *  Beat Click: PERFECT, GOOD, MISS.  Focus Tuner: STAGE.  Memory Match: MATCH, MISMATCH.
     */
    public function applyRound(TaskSession $session, string $result): array
    {
        if ($session->state !== 'playing') {
            throw new GameRuleException('session_not_playing');
        }
        $result = strtoupper($result);
        $allowed = [
            'beat_click' => ['PERFECT', 'GOOD', 'MISS'],
            'focus_tuner' => ['STAGE'],
            'memory_match' => ['MATCH', 'MISMATCH'],
        ][$session->minigame] ?? [];
        if (!in_array($result, $allowed, true)) {
            throw new GameRuleException('bad_result');
        }

        $state = [
            'points' => $session->points, 'target' => $session->target_points,
            'combo' => $session->combo, 'extra' => $session->extra_rounds, 'bonus' => $session->bonus_ready,
        ];

        if ($session->minigame === 'focus_tuner') {
            $state = FocusTunerRules::applyRound($state, $result, ['stage_points' => (int) Balance::get('focus_tuner.stage_points', 10)]);
            $cleared = FocusTunerRules::isCleared($state);
        } elseif ($session->minigame === 'memory_match') {
            $state = MemoryMatchRules::applyRound($state, $result, ['pair_points' => (int) Balance::get('memory.pair_points', 10)]);
            $cleared = MemoryMatchRules::isCleared($state);
        } else {
            $state = BeatClickRules::applyRound($state, $result, [
                'perfect' => (int) Balance::get('beat_click.perfect', 10),
                'good' => (int) Balance::get('beat_click.good', 6),
                'combo_bonus' => (int) Balance::get('beat_click.combo_bonus', 2),
                'max_extra_rounds' => (int) Balance::get('beat_click.max_extra_rounds', 3),
                'points_per_round' => (int) Balance::get('beat_click.points_per_round', 10),
            ]);
            $cleared = BeatClickRules::isCleared($state);
        }

        $session->update([
            'points' => $state['points'], 'target_points' => $state['target'], 'combo' => $state['combo'],
            'extra_rounds' => $state['extra'], 'bonus_ready' => $state['bonus'],
        ]);

        return $cleared ? $this->finish($session, 'cleared') : $this->summary($session);
    }

    /**
     * Finishes a session as "cleared" or "failed".
     * XP = base XP x difficulty multiplier x star multiplier (see Rewards::xp and ProgressionService for levels).
     * A failed session pays 25% effort XP, unless the player quit ($effort = false).
     */
    public function finish(TaskSession $session, string $state, bool $effort = true): array
    {
        return DB::transaction(function () use ($session, $state, $effort) {
            $task = $session->task;
            $base = (int) Balance::get("size.{$task->size}.xp");

            if ($state === 'cleared') {
                $stars = Rewards::stars($session->focus_current, $session->focus_max,
                    (float) Balance::get('reward.star3', 0.7), (float) Balance::get('reward.star2', 0.4));
                if ($session->minigame === 'memory_match') {
                    // Memory Match also has a flip budget: too many wrong tries lowers the stars.
                    $pairPoints = max(1, (int) Balance::get('memory.pair_points', 10));
                    $pairs = intdiv((int) $session->target_points, $pairPoints);
                    $tries = intdiv((int) $session->points, $pairPoints) + (int) $session->extra_rounds;
                    $stars = min($stars, MemoryMatchRules::flipStars($tries, $pairs,
                        (int) Balance::get('memory.budget_3_stars', 2), (int) Balance::get('memory.budget_2_stars', 3)));
                }
                $xp = Rewards::xp($base, (int) $task->difficulty, $stars, [
                    'diff2' => (float) Balance::get('xp.diff2', 1.2), 'diff3' => (float) Balance::get('xp.diff3', 1.5),
                    'star2' => (float) Balance::get('xp.star2', 1.15), 'star3' => (float) Balance::get('xp.star3', 1.3),
                ]);
                $coins = Rewards::coins($xp);
                $xp = $this->den->boostXp($session->user, $xp);        // Bookshelf: more XP, coins stay the same
                $task->update(['status' => 'done', 'completed_at' => now()]);
            } else {
                $stars = 0;
                $xp = $effort ? (int) round($base * (float) Balance::get('reward.fail_mult', 0.25)) : 0;
                $coins = 0;
                if ($task->status === 'open') {
                    $task->update(['status' => 'pending']);
                }
            }

            $info = $this->rewards->grant($session->user, $xp, $coins);
            $session->update([
                'state' => $state, 'stars' => $stars, 'xp_awarded' => $xp, 'coins_awarded' => $coins,
                'outcome_code' => $state, 'ended_at' => now(), 'reward_info' => $info,
            ]);
            $session->block?->update(['used' => true]);

            return $this->summary($session->refresh());
        });
    }

    /** Quit a session. A session that was never rolled is simply deleted. */
    public function abandon(TaskSession $session): void
    {
        if ($session->state === 'prep') {
            $session->delete();
        } elseif ($session->state === 'playing') {
            $this->finish($session, 'failed', false);
        }
    }

    public function summary(TaskSession $session): array
    {
        $out = [
            'state' => $session->state,
            'finished' => $session->isFinished(),
            'focus_current' => (int) $session->focus_current,
            'focus_max' => (int) $session->focus_max,
            'points' => (int) $session->points,
            'target' => (int) $session->target_points,
            'combo' => (int) $session->combo,
            'extra_rounds' => (int) $session->extra_rounds,
        ];
        if ($session->isFinished()) {
            $out['results'] = [
                'state' => $session->state,
                'band' => $session->band,
                'outcome' => $session->outcome_code,
                'stars' => (int) $session->stars,
                'xp' => (int) $session->xp_awarded,
                'coins' => (int) $session->coins_awarded,
                'focus_left' => (int) $session->focus_current,
                'focus_max' => (int) $session->focus_max,
                'minigame' => $session->minigame,
                'xp_info' => $session->reward_info,
                'learned' => $session->roll?->cards ?? [],
            ];
        }
        return $out;
    }
}
