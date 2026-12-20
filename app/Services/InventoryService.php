<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Card;
use App\Models\DenItem;
use App\Models\GearItem;
use App\Models\User;
use App\Models\UserCard;
use App\Models\UserDenItem;
use App\Models\UserGear;

/** Puts an item into the player's collection. Used by exploring, the shop and crafting. A second copy is kept as a duplicate (cards: a shard). */
class InventoryService
{
    /** kind is 'card', 'gear' or 'den'. Returns what was given, ready to show. */
    public function grant(User $user, string $kind, int $id): array
    {
        if ($kind === 'card') {
            $card = Card::findOrFail($id);
            $row = UserCard::where('user_id', $user->id)->where('card_id', $id)->first();
            if ($row) {
                $row->increment('shards');
            } else {
                UserCard::create(['user_id' => $user->id, 'card_id' => $id, 'level' => 1]);
            }
            return ['kind' => 'card', 'id' => $id, 'name' => $card->name, 'rarity' => $card->rarity, 'icon' => 'cards/' . $card->icon, 'duplicate' => (bool) $row];
        }
        if ($kind === 'gear') {
            $gear = GearItem::findOrFail($id);
            $row = UserGear::where('user_id', $user->id)->where('gear_id', $id)->first();
            $row ? $row->increment('copies') : UserGear::create(['user_id' => $user->id, 'gear_id' => $id]);
            return ['kind' => 'gear', 'id' => $id, 'name' => $gear->name, 'rarity' => $gear->rarity, 'icon' => 'gear/' . $gear->icon, 'duplicate' => (bool) $row];
        }
        if ($kind === 'den') {
            $den = DenItem::findOrFail($id);
            $row = UserDenItem::where('user_id', $user->id)->where('den_item_id', $id)->first();
            $row ? $row->increment('copies') : UserDenItem::create(['user_id' => $user->id, 'den_item_id' => $id]);
            return ['kind' => 'den', 'id' => $id, 'name' => $den->name, 'rarity' => $den->rarity, 'icon' => 'den/' . $den->icon, 'duplicate' => (bool) $row];
        }
        throw new GameRuleException('bad_item');
    }
}
