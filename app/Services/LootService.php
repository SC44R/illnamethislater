<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Card;
use App\Models\DenItem;
use App\Models\FreeTimeAction;
use App\Models\GearItem;
use App\Models\User;
use App\Support\Balance;
use App\Support\LootMath;
use App\Support\SeededRandom;
use Illuminate\Support\Facades\DB;

/** Exploring: a free-time block is spent in an area and gives 1 or 2 items by a weighted roll, with a pity rule for Rares. */
class LootService
{
    public const AREAS = ['library', 'cafe', 'park'];

    public function __construct(private PlannerService $planner, private InventoryService $inventory)
    {
    }

    /** The areas, with the level that unlocks each. */
    public function areas(User $user): array
    {
        return array_map(fn ($code) => [
            'code' => $code, 'level' => (int) Balance::get("areas.$code.level"), 'unlocked' => (int) $user->level >= (int) Balance::get("areas.$code.level"),
            'weights' => $this->weights($code),
        ], self::AREAS);
    }

    private function weights(string $area): array
    {
        return ['gear' => (int) Balance::get("areas.$area.weights.gear"), 'card' => (int) Balance::get("areas.$area.weights.card"), 'den' => (int) Balance::get("areas.$area.weights.den")];
    }

    /** How many free-time blocks are still unused today. */
    public function freeBlocksLeft(User $user): int
    {
        return $this->planner->today($user)->blocks->where('kind', 'free')->where('used', false)->count();
    }

    public function explore(User $user, string $area): array
    {
        if (!in_array($area, self::AREAS, true)) {
            throw new GameRuleException('bad_area');
        }
        if ((int) $user->level < (int) Balance::get("areas.$area.level")) {
            throw new GameRuleException('area_locked');
        }
        $block = $this->planner->today($user)->blocks->where('kind', 'free')->where('used', false)->first();
        if (!$block) {
            throw new GameRuleException('no_free_block');
        }

        return DB::transaction(function () use ($user, $area, $block) {
            $seed = random_int(1, 2147483647);
            $rng = new SeededRandom($seed);
            $count = $rng->int((int) Balance::get('loot.min_items', 1), (int) Balance::get('loot.max_items', 2));
            $rarityWeights = [
                'common' => (int) Balance::get('loot.rarity.common'), 'uncommon' => (int) Balance::get('loot.rarity.uncommon'), 'rare' => (int) Balance::get('loot.rarity.rare'),
            ];
            $force = LootMath::mustBeRare((int) $user->pity_counter, (int) Balance::get('loot.pity_after', 12));

            $items = [];
            for ($i = 0; $i < $count; $i++) {
                $rarity = ($i === 0 && $force) ? 'rare' : LootMath::rarity($rng, $rarityWeights);
                $kind = LootMath::kind($rng, $this->weights($area));
                $picked = $this->pick($kind, $rarity, $rng);
                $items[] = $this->inventory->grant($user, $picked['kind'], $picked['id']);
            }

            $gotRare = in_array('rare', array_column($items, 'rarity'), true);
            $user->forceFill(['pity_counter' => LootMath::nextPity((int) $user->pity_counter, $gotRare)])->save();
            $block->update(['used' => true]);
            FreeTimeAction::create(['user_id' => $user->id, 'time_block_id' => $block->id, 'type' => 'explore', 'area' => $area, 'seed' => $seed, 'result' => $items]);

            return ['area' => $area, 'items' => $items, 'pity' => (int) $user->pity_counter, 'free_blocks_left' => $this->freeBlocksLeft($user)];
        });
    }

    /** A random item of this kind and rarity. If there is none of that rarity, it tries lower rarities. */
    public function pick(string $kind, string $rarity, SeededRandom $rng): array
    {
        $model = ['card' => Card::class, 'gear' => GearItem::class, 'den' => DenItem::class][$kind];
        foreach (LootMath::fallbacks($rarity) as $r) {
            $pool = $model::where('rarity', $r)->orderBy('id')->pluck('id')->all();
            if ($pool) {
                return ['kind' => $kind, 'id' => $pool[$rng->int(0, count($pool) - 1)]];
            }
        }
        throw new GameRuleException('no_items');
    }
}
