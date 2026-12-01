<?php

namespace App\Support;

class Rewards
{
    /** Stars from the Focus left: 70% or more = 3, 40% or more = 2, above 0 = 1. */
    public static function stars(int $focus, int $focusMax, float $star3 = 0.7, float $star2 = 0.4): int
    {
        if ($focus <= 0 || $focusMax <= 0) {
            return 0;
        }
        $ratio = $focus / $focusMax;
        return $ratio >= $star3 ? 3 : ($ratio >= $star2 ? 2 : 1);
    }

    /** Coins are half of the XP. */
    public static function coins(int $xp): int
    {
        return (int) round($xp / 2);
    }

    /**
     * XP of a cleared task:  base XP x difficulty multiplier (1.0 / 1.2 / 1.5) x star multiplier (1.0 / 1.15 / 1.3).
     */
    public static function xp(int $base, int $difficulty, int $stars, array $c): int
    {
        $diff = [1 => 1.0, 2 => $c['diff2'], 3 => $c['diff3']][max(1, min(3, $difficulty))];
        $star = [0 => 1.0, 1 => 1.0, 2 => $c['star2'], 3 => $c['star3']][max(0, min(3, $stars))];
        return (int) round($base * $diff * $star);
    }
}
