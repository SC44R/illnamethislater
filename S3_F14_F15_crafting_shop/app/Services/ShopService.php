<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Card;
use App\Models\DenItem;
use App\Models\GearItem;
use App\Models\ShopPurchase;
use App\Models\ShopStock;
use App\Models\User;
use App\Support\Balance;
use App\Support\LootMath;
use App\Support\SeededRandom;
use Illuminate\Support\Facades\DB;

/** The shop: 6 items a day, the same for everyone on the same game day (chosen from the date). Coins buy them. */
class ShopService
{
    public function __construct(private PlannerService $planner, private InventoryService $inventory, private LootService $loot)
    {
    }

    /** Today's stock. It is made the first time it is needed. */
    public function stockFor(User $user)
    {
        $date = $this->planner->gameDate($user)->toDateString();
        $stock = ShopStock::whereDate('game_date', $date)->orderBy('id')->get();
        if ($stock->isNotEmpty()) {
            return $stock;
        }

        $rng = new SeededRandom(crc32($date));
        $rarityWeights = ['common' => (int) Balance::get('loot.rarity.common'), 'uncommon' => (int) Balance::get('loot.rarity.uncommon'), 'rare' => (int) Balance::get('loot.rarity.rare')];
        $want = (int) Balance::get('shop.items', 6);
        $taken = [];
        for ($try = 0; $try < 60 && count($taken) < $want; $try++) {
            $kind = LootMath::kind($rng, ['card' => 40, 'gear' => 40, 'den' => 20]);
            $picked = $this->loot->pick($kind, LootMath::rarity($rng, $rarityWeights), $rng);
            $key = $picked['kind'] . ':' . $picked['id'];
            if (isset($taken[$key])) {
                continue;
            }
            $taken[$key] = $picked;
        }
        foreach ($taken as $picked) {
            $rarity = $this->itemOf($picked['kind'], $picked['id'])->rarity;
            ShopStock::create(['game_date' => $date, 'item_type' => $picked['kind'], 'item_id' => $picked['id'], 'price' => (int) Balance::get("shop.price.$rarity")]);
        }
        return ShopStock::whereDate('game_date', $date)->orderBy('id')->get();
    }

    private function itemOf(string $kind, int $id)
    {
        return ['card' => Card::class, 'gear' => GearItem::class, 'den' => DenItem::class][$kind]::findOrFail($id);
    }

    /** For the browser. */
    public function view(User $user): array
    {
        $bought = ShopPurchase::where('user_id', $user->id)->pluck('shop_stock_id')->all();
        return $this->stockFor($user)->map(function ($s) use ($bought) {
            $item = $this->itemOf($s->item_type, $s->item_id);
            return [
                'id' => $s->id, 'kind' => $s->item_type, 'name' => $item->name, 'rarity' => $item->rarity, 'price' => (int) $s->price,
                'icon' => ['card' => 'cards/', 'gear' => 'gear/', 'den' => 'den/'][$s->item_type] . $item->icon, 'bought' => in_array($s->id, $bought, true),
            ];
        })->values()->all();
    }

    /** Buying checks the coins and that the item is in today's stock and not yet bought. All or nothing. */
    public function buy(User $user, int $stockId): array
    {
        return DB::transaction(function () use ($user, $stockId) {
            $stock = $this->stockFor($user)->firstWhere('id', $stockId);
            if (!$stock) {
                throw new GameRuleException('not_in_stock');
            }
            if (ShopPurchase::where('user_id', $user->id)->where('shop_stock_id', $stock->id)->exists()) {
                throw new GameRuleException('already_bought');
            }
            if ((int) $user->coins < (int) $stock->price) {
                throw new GameRuleException('not_enough_coins');
            }
            $user->forceFill(['coins' => $user->coins - $stock->price])->save();
            ShopPurchase::create(['user_id' => $user->id, 'shop_stock_id' => $stock->id]);
            return ['item' => $this->inventory->grant($user, $stock->item_type, $stock->item_id), 'coins' => (int) $user->coins];
        });
    }
}
