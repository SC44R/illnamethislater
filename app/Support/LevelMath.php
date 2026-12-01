<?php

namespace App\Support;

/** Pure levelling maths. XP is stored as the progress inside the current level. */
class LevelMath
{
    /** XP needed to go from level $level to $level + 1:  base + step x level  (60 + 40 x L). */
    public static function xpToNext(int $level, int $base = 60, int $step = 40): int
    {
        return $base + $step * $level;
    }

    /**
     * Adds $gain XP. Returns ['level', 'xp', 'levels_gained'].
     * Several level-ups from one gain are handled. At the level cap XP stops accumulating.
     */
    public static function apply(int $level, int $xp, int $gain, int $cap = 10, int $base = 60, int $step = 40): array
    {
        $gained = 0;
        if ($level >= $cap) {
            return ['level' => $level, 'xp' => 0, 'levels_gained' => 0];
        }
        $xp += max(0, $gain);
        while ($level < $cap && $xp >= self::xpToNext($level, $base, $step)) {
            $xp -= self::xpToNext($level, $base, $step);
            $level++;
            $gained++;
        }
        if ($level >= $cap) {
            $xp = 0;
        }
        return ['level' => $level, 'xp' => $xp, 'levels_gained' => $gained];
    }
}
