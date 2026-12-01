<?php

namespace App\Support;

/** Scoring and layout rules for the Focus Tuner minigame (pure maths). */
class FocusTunerRules
{
    /** The browser reports 'STAGE' each time a stage is tuned in. Each stage is worth the same points. */
    public static function applyRound(array $s, string $result, array $c): array
    {
        if (strtoupper($result) === 'STAGE') {
            $s['points'] += $c['stage_points'];
        }
        return $s;
    }

    public static function isCleared(array $s): bool
    {
        return $s['points'] >= $s['target'];
    }

    /** Shortest distance between two angles in degrees (0 to 180). */
    public static function angleDistance(float $a, float $b): float
    {
        $d = fmod(abs($a - $b), 360);
        return $d > 180 ? 360 - $d : $d;
    }

    /**
     * Makes the stages: a hidden sweet-spot angle, a window, a falloff and some decoy peaks.
     * Each sweet spot is at least 40 degrees from the one before, and decoys keep away from the sweet spot.
     */
    public static function stages(int $count, array $params, SeededRandom $rng): array
    {
        $stages = [];
        $previous = null;
        for ($i = 0; $i < $count; $i++) {
            do {
                $sweet = $rng->int(0, 359);
            } while ($previous !== null && self::angleDistance($sweet, $previous) < 40);
            $previous = $sweet;

            $decoys = [];
            for ($d = 0; $d < ($params['decoys'] ?? 0); $d++) {
                $tries = 0;
                do {
                    $candidate = $rng->int(0, 359);
                    $ok = self::angleDistance($candidate, $sweet) >= 60;
                    foreach ($decoys as $other) {
                        $ok = $ok && self::angleDistance($candidate, $other) >= 40;
                    }
                } while (!$ok && ++$tries < 50);
                $decoys[] = $candidate;
            }

            $stages[] = [
                'sweet' => $sweet, 'window' => $params['window'], 'falloff' => $params['falloff'],
                'wobble' => $params['wobble'], 'holdMs' => $params['holdMs'], 'decoys' => $decoys,
            ];
        }
        return $stages;
    }
}
