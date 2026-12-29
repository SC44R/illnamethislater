<?php

namespace App\Services;

use App\Models\MemoryPair;
use App\Models\MinigameConfig;
use App\Models\TaskSession;
use App\Support\Balance;
use App\Support\FocusTunerRules;
use App\Support\MemoryMatchRules;
use App\Support\SeededRandom;

/**
 * Builds the minigame configuration of a session from its seed, the task and the roll band.
 * The same seed always gives the same layout (so a bug can be replayed). The browser never makes its own random numbers.
 */
class MinigameFactory
{
    public function __construct(private StatsService $stats, private DistractionScheduler $scheduler, private GearService $gear, private DenService $den)
    {
    }

    /** Fills the session (state becomes "playing") and returns the config the browser needs. */
    public function build(TaskSession $session, string $band): array
    {
        $task = $session->task;
        $stats = $this->stats->compute($session->user);

        // Easy = one step easier, Hard = one step harder (never below 1 or above 3).
        $delta = (int) Balance::get("band.$band.difficulty", 0);
        $difficulty = max(1, min(3, (int) $task->difficulty + $delta));

        $params = MinigameConfig::where('minigame', $session->minigame)->where('difficulty', $difficulty)->firstOrFail()->params;

        $focusMax = max(1, $stats['focus_max'] + (int) Balance::get("band.$band.focus", 0));
        // Comfy Chair: more Focus on the first task after free time (the block before this one is free)
        $den = $this->den->bonuses($session->user);
        if ($den['after_free_focus'] && $session->block?->dayPlanHasFreeBefore()) {
            $focusMax += $den['after_free_focus'];
        }
        $startCost = max(2, (int) Balance::get("size.{$task->size}.start_cost") - $stats['drive']);
        $focusNow = max(1, $focusMax - $startCost);

        // The part that is different for each minigame
        [$target, $specific] = match ($session->minigame) {
            'focus_tuner' => $this->focusTuner($session, $task->size, $params),
            'memory_match' => $this->memoryMatch($session, (int) $task->difficulty, $params),
            default => $this->beatClick($session, $task->size, $params),
        };

        // Tools from equipped gear: the Eraser has charges, the Planner is passive
        $tools = $this->gear->toolCodes($session->user);
        $charges = in_array('tool_eraser', $tools, true) ? ['eraser' => (int) Balance::get('tools.eraser_charges', 1)] : [];

        $session->update([
            'band' => $band, 'difficulty' => $difficulty, 'state' => 'playing', 'focus_max' => $focusMax,
            'focus_current' => $focusNow, 'target_points' => $target, 'started_at' => now(), 'tool_charges' => $charges ?: null,
        ]);

        $config = [
            'sessionId' => $session->id, 'minigame' => $session->minigame, 'seed' => (int) $session->seed,
            'band' => $band, 'difficulty' => $difficulty, 'target_points' => $target, 'params' => $params,
            'focus_max' => $focusMax, 'focus_current' => $focusNow, 'start_cost' => $startCost,
            'tools' => ['eraser' => $charges['eraser'] ?? 0, 'planner' => $den['planner'] || in_array('tool_planner', $tools, true)],
        ] + $specific;
        $config['distractions'] = $this->scheduler->build($session->refresh(), $stats);

        $session->update(['config' => $config]);
        return $config;
    }

    /** The config of a club practice run: no dice, no Focus, no distractions. Built-in pairs only for Memory Match. */
    public function practice(string $minigame, int $seed): array
    {
        $difficulty = $minigame === 'beat_click' ? 2 : 1;
        $params = MinigameConfig::where('minigame', $minigame)->where('difficulty', $difficulty)->firstOrFail()->params;
        $rng = new SeededRandom($seed ^ 0x0C10B);

        $specific = match ($minigame) {
            'focus_tuner' => [
                'stages' => FocusTunerRules::stages(5, $params, $rng),
                'steady_drain' => (float) Balance::get('focus_tuner.steady_drain', 35),
                'steady_regen' => (float) Balance::get('focus_tuner.steady_regen', 20),
                'miss_decay' => (float) Balance::get('focus_tuner.miss_decay', 0.5),
            ],
            'memory_match' => (function () use ($rng) {
                $pairs = array_map(fn ($p) => [$p->text_a, $p->text_b], array_slice($this->shuffle(MemoryPair::whereNull('owner_id')->orderBy('id')->get()->all(), $rng), 0, 8));
                $layout = MemoryMatchRules::layout($pairs, 0, $rng);
                return ['pairs' => count($pairs), 'cols' => 4, 'cards' => $layout['cards'], 'locked' => []];
            })(),
            default => ['rounds' => 60, 'layout' => $this->beatClickLayout($seed, 60, $params)],
        };

        return ['minigame' => $minigame, 'seed' => $seed, 'params' => $params] + $specific;
    }

    /* ---------------------------------------------------------------- Beat Click */
    private function beatClick(TaskSession $session, string $size, array $params): array
    {
        $rounds = (int) Balance::get("size.$size.rounds");
        $extra = (int) Balance::get('beat_click.max_extra_rounds', 3);
        $target = $rounds * (int) Balance::get('beat_click.points_per_round', 10);

        return [$target, ['rounds' => $rounds, 'layout' => $this->beatClickLayout($session->seed, $rounds + $extra, $params)]];
    }

    /** One entry per round: where the green zone sits (and a fake red zone on difficulty 3). */
    private function beatClickLayout(int $seed, int $roundCount, array $params): array
    {
        $rng = new SeededRandom(((int) $seed) ^ 0x0BEA7C11);
        $layout = [];
        for ($i = 0; $i < $roundCount; $i++) {
            $center = $params['shift'] ? round($rng->float(0.2, 0.8), 3) : 0.5;
            $fake = null;
            if (($params['fakeZones'] ?? 0) > 0) {
                for ($try = 0; $try < 10; $try++) {
                    $candidate = round($rng->float(0.1, 0.9), 3);
                    if (abs($candidate - $center) >= 0.25) {
                        $fake = $candidate;
                        break;
                    }
                }
                $fake ??= $center > 0.5 ? 0.15 : 0.85;
            }
            $layout[] = ['center' => $center, 'fake' => $fake];
        }
        return $layout;
    }

    /* ---------------------------------------------------------------- Focus Tuner */
    private function focusTuner(TaskSession $session, string $size, array $params): array
    {
        $stages = (int) Balance::get("size.$size.stages");
        $target = $stages * (int) Balance::get('focus_tuner.stage_points', 10);
        $rng = new SeededRandom(((int) $session->seed) ^ 0x070FACE5);

        return [$target, [
            'stages' => FocusTunerRules::stages($stages, $params, $rng),
            'steady_drain' => (float) Balance::get('focus_tuner.steady_drain', 35),
            'steady_regen' => (float) Balance::get('focus_tuner.steady_regen', 20),
            'miss_decay' => (float) Balance::get('focus_tuner.miss_decay', 0.5),
        ]];
    }

    /* ---------------------------------------------------------------- Memory Match */
    private function memoryMatch(TaskSession $session, int $taskDifficulty, array $params): array
    {
        // The board follows the task's own difficulty, not the dice. Odd boards (3x3, 5x5) leave the middle tile free.
        $cols = (int) Balance::get("memory.grid.$taskDifficulty");
        $pairCount = intdiv($cols * $cols, 2);
        $target = $pairCount * (int) Balance::get('memory.pair_points', 10);
        $rng = new SeededRandom(((int) $session->seed) ^ 0x3E30C0DE);

        // The player's own pairs come first, then built-in pairs fill the rest.
        $custom = $this->shuffle(MemoryPair::where('owner_id', $session->user_id)->orderBy('id')->get()->all(), $rng);
        $builtIn = $this->shuffle(MemoryPair::whereNull('owner_id')->orderBy('id')->get()->all(), $rng);
        $chosen = array_slice(array_merge($custom, $builtIn), 0, $pairCount);
        $pairs = array_map(fn ($p) => [$p->text_a, $p->text_b], $chosen);

        $layout = MemoryMatchRules::layout($pairs, (int) ($params['locked'] ?? 0), $rng);

        return [$target, [
            'pairs' => count($pairs), 'cols' => $cols, 'cards' => $layout['cards'], 'locked' => $layout['locked'],
            'custom_used' => min(count($custom), $pairCount),
        ]];
    }

    private function shuffle(array $items, SeededRandom $rng): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $rng->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }
}
