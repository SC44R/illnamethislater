<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\User;
use App\Models\UserDenItem;
use App\Support\Balance;
use Illuminate\Support\Facades\DB;

/**
 * The den: den items found as loot or bought are placed in slots of the room. Only PLACED items give bonuses,
 * so removing an item removes its bonus at once. One item per slot; the number of slots follows the level.
 */
class DenService
{
    public function slotCount(User $user): int
    {
        $unlocked = DB::table('unlocks')->where('unlock_type', 'den_slot')->where('level', '<=', max(1, (int) $user->level))
            ->pluck('value')->map(fn ($v) => (int) $v)->max();

        return max((int) Balance::get('den.base_slots', 4), (int) $unlocked);
    }

    /** The codes of the items that are placed in a slot the player has. */
    public function placedCodes(User $user): array
    {
        return UserDenItem::with('den')->where('user_id', $user->id)->whereNotNull('slot_index')
            ->where('slot_index', '<', $this->slotCount($user))->get()->map(fn ($u) => $u->den->code)->values()->all();
    }

    /** Everything the placed items add up to. */
    public function bonuses(User $user): array
    {
        $has = array_flip($this->placedCodes($user));
        $v = fn (string $code, string $key, int $default) => isset($has[$code]) ? (int) Balance::get("den.$key", $default) : 0;

        return [
            'focus' => $v('lamp', 'lamp_focus', 5),
            'calm' => $v('plant', 'plant_calm', 1),
            'willpower' => $v('motivation_poster', 'poster_willpower', 1),
            'backlog_reduction' => $v('tidy_desk', 'desk_backlog', 1),
            'after_free_focus' => $v('comfy_chair', 'chair_focus', 5),
            'xp_percent' => $v('bookshelf', 'bookshelf_xp', 10),
            'planner' => isset($has['whiteboard']),
        ];
    }

    /** Task XP with the Bookshelf bonus. */
    public function boostXp(User $user, int $xp): int
    {
        return (int) round($xp * (100 + $this->bonuses($user)['xp_percent']) / 100);
    }

    public function place(User $user, int $userDenId, int $slot): void
    {
        DB::transaction(function () use ($user, $userDenId, $slot) {
            $row = UserDenItem::where('user_id', $user->id)->lockForUpdate()->find($userDenId);
            if (!$row) {
                throw new GameRuleException('den_not_owned');
            }
            if ($slot < 0 || $slot >= $this->slotCount($user)) {
                throw new GameRuleException('slot_locked');
            }
            if (UserDenItem::where('user_id', $user->id)->where('slot_index', $slot)->where('id', '!=', $row->id)->exists()) {
                throw new GameRuleException('slot_taken');
            }
            $row->update(['slot_index' => $slot]);
        });
    }

    public function remove(User $user, int $userDenId): void
    {
        $row = UserDenItem::where('user_id', $user->id)->find($userDenId);
        if (!$row) {
            throw new GameRuleException('den_not_owned');
        }
        $row->update(['slot_index' => null]);
    }

    /** For the browser. */
    public function state(User $user): array
    {
        return [
            'slots' => $this->slotCount($user),
            'items' => UserDenItem::with('den')->where('user_id', $user->id)->orderBy('den_item_id')->get()->map(fn ($u) => [
                'id' => $u->id, 'code' => $u->den->code, 'name' => $u->den->name, 'rarity' => $u->den->rarity, 'icon' => 'den/' . $u->den->icon,
                'copies' => (int) $u->copies, 'description' => $u->den->description,
                'slot' => $u->slot_index === null ? null : (int) $u->slot_index,
            ])->values()->all(),
        ];
    }
}
