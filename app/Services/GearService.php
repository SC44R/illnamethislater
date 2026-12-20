<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\GearSet;
use App\Models\User;
use App\Models\UserGear;
use App\Support\GearMath;
use Illuminate\Support\Facades\DB;

/** Gear: four slots (desk, headphones, bag, watch), equipping, and the bonuses of what is equipped. */
class GearService
{
    /** desk and headphones from the start, bag at level 3 and watch at level 5 (table unlocks, type gear_slot). */
    public function unlockedSlots(User $user): array
    {
        $extra = DB::table('unlocks')->where('unlock_type', 'gear_slot')->where('level', '<=', max(1, (int) $user->level))->pluck('value')->all();
        return array_merge(['desk', 'headphones'], $extra);
    }

    public function owned(User $user)
    {
        return UserGear::with('gear')->where('user_id', $user->id)->get();
    }

    /** Everything equipped, added up (stats, luck, longer windows, set bonuses). See GearMath. */
    public function bonuses(User $user): array
    {
        $setCodes = GearSet::pluck('code', 'id');
        $items = UserGear::with('gear')->where('user_id', $user->id)->where('equipped', true)->get()->map(fn ($ug) => [
            'willpower' => $ug->gear->willpower, 'focus' => $ug->gear->focus, 'calm' => $ug->gear->calm, 'drive' => $ug->gear->drive,
            'luck' => $ug->gear->luck, 'window_ms' => $ug->gear->window_ms, 'effect_code' => $ug->gear->effect_code,
            'set_code' => $ug->gear->set_id ? $setCodes[$ug->gear->set_id] : null, 'upgrade_level' => $ug->upgrade_level,
        ])->all();
        $sets = GearSet::all()->mapWithKeys(fn ($s) => [$s->code => ['bonus2' => $s->bonus2, 'bonus4' => $s->bonus4]])->all();

        return GearMath::totals($items, $sets);
    }

    /** The tools you carry: effect codes such as tool_eraser and tool_planner. */
    public function toolCodes(User $user): array
    {
        return UserGear::with('gear')->where('user_id', $user->id)->where('equipped', true)->get()
            ->map(fn ($ug) => $ug->gear->effect_code)->filter(fn ($c) => $c && str_starts_with($c, 'tool_'))->values()->all();
    }

    /** Equip a piece. It replaces whatever is in the same slot. The slot must be unlocked. */
    public function equip(User $user, int $userGearId): void
    {
        $row = UserGear::with('gear')->where('user_id', $user->id)->find($userGearId);
        if (!$row) {
            throw new GameRuleException('gear_not_owned');
        }
        if (!in_array($row->gear->slot, $this->unlockedSlots($user), true)) {
            throw new GameRuleException('slot_locked');
        }
        DB::transaction(function () use ($user, $row) {
            UserGear::where('user_id', $user->id)->whereHas('gear', fn ($q) => $q->where('slot', $row->gear->slot))->update(['equipped' => false]);
            $row->update(['equipped' => true]);
        });
    }

    public function unequip(User $user, int $userGearId): void
    {
        $row = UserGear::where('user_id', $user->id)->find($userGearId);
        if (!$row) {
            throw new GameRuleException('gear_not_owned');
        }
        $row->update(['equipped' => false]);
    }

    /** For the browser: owned gear, which slots work, and how far along each set is. */
    public function state(User $user): array
    {
        $setNames = GearSet::pluck('name', 'id');
        $owned = $this->owned($user);
        $equippedPerSet = [];
        foreach ($owned->where('equipped', true) as $ug) {
            if ($ug->gear->set_id) {
                $equippedPerSet[$ug->gear->set_id] = ($equippedPerSet[$ug->gear->set_id] ?? 0) + 1;
            }
        }
        return [
            'slots' => $this->unlockedSlots($user),
            'owned' => $owned->sortBy(fn ($ug) => $ug->gear->sort_order)->values()->map(fn ($ug) => [
                'id' => $ug->id, 'gear_id' => $ug->gear_id, 'name' => $ug->gear->name, 'slot' => $ug->gear->slot, 'rarity' => $ug->gear->rarity,
                'icon' => $ug->gear->icon, 'description' => $ug->gear->description, 'set' => $ug->gear->set_id ? $setNames[$ug->gear->set_id] : null,
                'copies' => (int) $ug->copies, 'upgrade_level' => (int) $ug->upgrade_level, 'equipped' => (bool) $ug->equipped,
            ])->all(),
            'sets' => GearSet::all()->map(fn ($s) => ['name' => $s->name, 'pieces' => $equippedPerSet[$s->id] ?? 0, 'bonus2' => $s->bonus2, 'bonus4' => $s->bonus4])->all(),
        ];
    }
}
