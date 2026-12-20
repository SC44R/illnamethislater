<?php

namespace App\Services;

use App\Models\User;
use App\Support\Balance;

/**
 * Works out the four stats of a player.
 * Gear bonuses are added here (Sprint 3). Den bonuses arrive in Sprint 4.
 */
class StatsService
{
    public function __construct(private BacklogService $backlog, private GearService $gear)
    {
    }

    public function compute(User $user): array
    {
        $type = $user->type;
        $base = [
            'focus' => (int) ($type?->base_focus ?? 0),
            'willpower' => (int) ($type?->base_willpower ?? 0),
            'calm' => (int) ($type?->base_calm ?? 0),
            'drive' => (int) ($type?->base_drive ?? 0),
        ];
        $gear = $this->gear->bonuses($user);                       // equipped gear and its set bonuses
        $penalty = $this->backlog->penalty($user, $base['calm'] + $gear['calm']);

        return self::calculate($base, max(1, (int) $user->level), $penalty, [
            'per_level' => (int) Balance::get('focus.per_level', 5),
            'backlog_cost' => (int) Balance::get('focus.backlog_cost', 2),
            'min' => (int) Balance::get('focus.min', 30),
        ], $gear);
    }

    /** Pure maths, so it can be tested without a database. */
    public static function calculate(array $base, int $level, int $backlogPenalty, array $c, array $gear = []): array
    {
        $gearFocus = (int) ($gear['focus'] ?? 0);
        $denFocus = 0;    // Sprint 4
        $focus = $base['focus'] + $c['per_level'] * ($level - 1) + $gearFocus + $denFocus - $c['backlog_cost'] * $backlogPenalty;

        return [
            'focus_max' => max($c['min'], $focus),
            'willpower' => max(0, $base['willpower'] + (int) ($gear['willpower'] ?? 0)),
            'calm' => max(0, $base['calm'] + (int) ($gear['calm'] ?? 0)),
            'drive' => max(0, $base['drive'] + (int) ($gear['drive'] ?? 0)),
            'backlog_penalty' => $backlogPenalty,
            // from gear: luck for the Fate Roll, a longer time to dismiss, forgiving the first slip, less noise damage
            'luck' => (int) ($gear['luck'] ?? 0),
            'window_ms' => (int) ($gear['window_ms'] ?? 0),
            'forgive' => (bool) ($gear['forgive'] ?? false),
            'space_damage_reduction' => (int) ($gear['space_damage_reduction'] ?? 0),
        ];
    }
}
