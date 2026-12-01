<?php

namespace App\Support;

/** Pure card maths (no database): grades into roll modifiers, card level bonus, hand size. */
class CardMath
{
    public const STRONG = ['Extremely Effective', 'Effective'];

    /** The roll modifier of a grade, from the grade_modifiers table. Unknown grades count as 0. */
    public static function gradeModifier(string $grade, array $table): int
    {
        return (int) ($table[$grade] ?? 0);
    }

    /** Card level 3 and 5 add a bonus, but only when the card is Effective or better. */
    public static function levelBonus(int $level, string $grade, int $level3Bonus = 1, int $level5Bonus = 1): int
    {
        if (!in_array($grade, self::STRONG, true)) {
            return 0;
        }
        return ($level >= 3 ? $level3Bonus : 0) + ($level >= 5 ? $level5Bonus : 0);
    }

    /** The full modifier of a card for a cause. */
    public static function cardModifier(string $grade, int $level, array $table, int $l3 = 1, int $l5 = 1): int
    {
        return self::gradeModifier($grade, $table) + self::levelBonus($level, $grade, $l3, $l5);
    }

    /** Hand size for a level. $slotLevels = [1 => 3, 4 => 4, 8 => 5] (level => slots). */
    public static function handSlots(int $level, array $slotLevels): int
    {
        $slots = 3;
        foreach ($slotLevels as $minLevel => $count) {
            if ($level >= $minLevel) {
                $slots = max($slots, (int) $count);
            }
        }
        return $slots;
    }

    /** A card played in roll number N cannot be played in the next $cooldown rolls. */
    public static function cooldownUntil(int $rollNumber, int $cooldown): int
    {
        return $rollNumber + $cooldown;
    }

    /** Can the card be played in roll number $nextRoll? */
    public static function isAvailable(int $cooldownUntil, int $nextRoll): bool
    {
        return $nextRoll > $cooldownUntil;
    }
}
