<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\GearItem;
use App\Models\User;
use App\Models\UserCard;
use App\Models\UserGear;
use App\Support\Balance;
use App\Support\LootMath;
use App\Support\SeededRandom;
use Illuminate\Support\Facades\DB;

/** The workshop. Every recipe is all-or-nothing (one database transaction). */
class CraftingService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /** Upgrade: you need 3 copies of a piece. 2 are used up and the piece gets +1 upgrade level (up to +3). */
    public function upgrade(User $user, int $userGearId): array
    {
        return DB::transaction(function () use ($user, $userGearId) {
            $row = UserGear::where('user_id', $user->id)->lockForUpdate()->find($userGearId);
            if (!$row) {
                throw new GameRuleException('gear_not_owned');
            }
            $need = (int) Balance::get('craft.upgrade_copies', 3);
            if ($row->upgrade_level >= (int) Balance::get('craft.upgrade_max', 3)) {
                throw new GameRuleException('max_upgrade');
            }
            if ($row->copies < $need) {
                throw new GameRuleException('not_enough_copies');
            }
            $row->update(['copies' => $row->copies - ($need - 1), 'upgrade_level' => $row->upgrade_level + 1]);
            return ['upgrade_level' => $row->upgrade_level, 'copies' => $row->copies];
        });
    }

    /** Fuse: 3 spare copies of gear of one rarity + coins give 1 random piece of the next rarity. */
    public function fuse(User $user, string $rarity): array
    {
        $target = LootMath::nextRarity($rarity);
        if (!$target) {
            throw new GameRuleException('cannot_fuse_rare');
        }
        $count = (int) Balance::get('craft.fuse_count', 3);
        $cost = (int) Balance::get("craft.fuse_cost.$rarity");

        return DB::transaction(function () use ($user, $rarity, $target, $count, $cost) {
            if ((int) $user->coins < $cost) {
                throw new GameRuleException('not_enough_coins');
            }
            $rows = UserGear::with('gear')->where('user_id', $user->id)->where('copies', '>', 1)
                ->whereHas('gear', fn ($q) => $q->where('rarity', $rarity))->orderByDesc('copies')->get();
            if ($rows->sum(fn ($r) => $r->copies - 1) < $count) {
                throw new GameRuleException('not_enough_extras');
            }
            $left = $count;
            foreach ($rows as $r) {
                $take = min($left, $r->copies - 1);
                $r->update(['copies' => $r->copies - $take]);
                $left -= $take;
                if ($left === 0) {
                    break;
                }
            }
            $user->forceFill(['coins' => $user->coins - $cost])->save();

            // the new piece: one the player does not own yet if possible
            $pool = GearItem::where('rarity', $target)->orderBy('id')->pluck('id')->all();
            $owned = UserGear::where('user_id', $user->id)->pluck('gear_id')->all();
            $fresh = array_values(array_diff($pool, $owned));
            $choose = $fresh ?: $pool;
            $rng = new SeededRandom(random_int(1, 2147483647));
            $item = $this->inventory->grant($user, 'gear', $choose[$rng->int(0, count($choose) - 1)]);

            return ['item' => $item, 'coins' => (int) $user->coins];
        });
    }

    /** 5 shards of a card (from duplicates) give 1 skill point. */
    public function shards(User $user, int $cardId): array
    {
        return DB::transaction(function () use ($user, $cardId) {
            $row = UserCard::where('user_id', $user->id)->where('card_id', $cardId)->lockForUpdate()->first();
            $need = (int) Balance::get('craft.shards_per_point', 5);
            if (!$row) {
                throw new GameRuleException('card_not_owned');
            }
            if ($row->shards < $need) {
                throw new GameRuleException('not_enough_shards');
            }
            $row->update(['shards' => $row->shards - $need]);
            $user->forceFill(['skill_points' => $user->skill_points + 1])->save();
            return ['skill_points' => (int) $user->skill_points, 'shards' => (int) $row->shards];
        });
    }
}
