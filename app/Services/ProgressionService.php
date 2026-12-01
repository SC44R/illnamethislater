<?php

namespace App\Services;

use App\Models\User;
use App\Support\Balance;
use App\Support\LevelMath;
use Illuminate\Support\Facades\DB;

/**
 * XP, levels and unlocks. XP is stored as the progress inside the current level.
 * A level-up gives 1 skill point and unlocks whatever the unlocks table lists for that level.
 */
class ProgressionService
{
    private function cfg(): array
    {
        return [
            'cap' => (int) Balance::get('xp.level_cap', 10),
            'base' => (int) Balance::get('xp.curve_base', 60),
            'step' => (int) Balance::get('xp.curve_step', 40),
        ];
    }

    /** Gives XP and coins to a player and handles every level-up. Returns the details for the results screen. */
    public function award(User $user, int $xp, int $coins): array
    {
        $c = $this->cfg();
        $before = max(1, (int) $user->level);
        $r = LevelMath::apply($before, (int) $user->xp, $xp, $c['cap'], $c['base'], $c['step']);

        $user->forceFill([
            'level' => $r['level'],
            'xp' => $r['xp'],
            'skill_points' => (int) $user->skill_points + $r['levels_gained'],
            'coins' => (int) $user->coins + max(0, $coins),
        ])->save();

        $unlocks = $r['levels_gained'] > 0
            ? DB::table('unlocks')->whereBetween('level', [$before + 1, $r['level']])->orderBy('level')->get(['level', 'unlock_type', 'value'])
                ->map(fn ($u) => ['level' => (int) $u->level, 'type' => $u->unlock_type, 'value' => $u->value])->all()
            : [];

        return $this->info($user, $xp, $coins, $before, $r['levels_gained'], $unlocks);
    }

    /** The progress numbers the browser shows (also used by the room HUD). */
    public function info(User $user, int $xpGain = 0, int $coins = 0, ?int $levelBefore = null, int $levelsGained = 0, array $unlocks = []): array
    {
        $c = $this->cfg();
        $level = max(1, (int) $user->level);
        $atCap = $level >= $c['cap'];

        return [
            'xp_gain' => $xpGain, 'coins' => $coins,
            'level_before' => $levelBefore ?? $level, 'level_after' => $level, 'levels_gained' => $levelsGained,
            'xp_in_level' => (int) $user->xp, 'xp_needed' => $atCap ? 0 : LevelMath::xpToNext($level, $c['base'], $c['step']),
            'at_cap' => $atCap, 'skill_points_gained' => $levelsGained, 'unlocks' => $unlocks,
        ];
    }
}
