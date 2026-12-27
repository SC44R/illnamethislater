<?php

namespace App\Support;

/** Pure club practice maths (no database): the score of a run and the medal it earns. */
class PracticeMath
{
    /** Beat Click: points for PERFECT and GOOD. Focus Tuner: stages. Memory Match: pairs found. */
    public static function score(string $minigame, array $results, int $perfect = 10, int $good = 6): int
    {
        $n = array_count_values($results);

        return match ($minigame) {
            'focus_tuner' => $n['STAGE'] ?? 0,
            'memory_match' => $n['MATCH'] ?? 0,
            default => ($n['PERFECT'] ?? 0) * $perfect + ($n['GOOD'] ?? 0) * $good,
        };
    }

    /** $t = ['bronze' => x, 'silver' => y, 'gold' => z]. Reaching a threshold exactly earns that medal. */
    public static function medal(int $score, array $t): ?string
    {
        foreach (['gold', 'silver', 'bronze'] as $medal) {
            if ($score >= $t[$medal]) {
                return $medal;
            }
        }
        return null;
    }
}
