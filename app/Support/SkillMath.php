<?php

namespace App\Support;

/** Pure skill tree maths (no database): the branch order and the chain bonus. */
class SkillMath
{
    /** The order a chain must follow. */
    public const BRANCHES = ['Starting', 'Sustaining', 'Recovering'];

    /**
     * Chain bonus for cards played in branch order (Starting, then Sustaining, then Recovering).
     * $branches is the branch of each played card, in the order they were played.
     * Two neighbours in order give one step, all three give two steps.
     */
    public static function chainBonus(array $branches, int $step = 1): int
    {
        $best = 0;
        $run = 0;
        $previous = null;
        foreach ($branches as $branch) {
            $rank = array_search($branch, self::BRANCHES, true);
            $run = ($rank !== false && $previous !== null && $rank === $previous + 1) ? $run + 1 : 0;
            $best = max($best, $run);
            $previous = $rank === false ? null : $rank;
        }
        return $best * $step;
    }
}
