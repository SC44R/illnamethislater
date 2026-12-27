<?php

namespace App\Support;

/** Pure complication maths (no database). */
class Complication
{
    /**
     * Picks the second cause of a task attempt, or null. It depends only on the player, the task and the game day,
     * so backing out of the dice scene and starting again cannot change it.
     * $otherCauseIds must not contain the task's own cause.
     */
    public static function pick(int $userId, int $taskId, string $date, int $chance, array $otherCauseIds): ?int
    {
        $rng = new SeededRandom(crc32("complication:$userId:$taskId:$date"));
        if (!$otherCauseIds || $rng->int(1, 100) > $chance) {
            return null;
        }
        return (int) $otherCauseIds[$rng->int(0, count($otherCauseIds) - 1)];
    }

    /** With two causes a card is worth the average of its two modifiers, rounded down. */
    public static function combine(int $first, int $second): int
    {
        return (int) floor(($first + $second) / 2);
    }
}
