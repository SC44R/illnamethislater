<?php

namespace App\Support;

/** Pure loot maths (no database): rarity, kind of loot, and the pity rule. */
class LootMath
{
    /** Picks 'common', 'uncommon' or 'rare' from weights such as ['common' => 70, 'uncommon' => 25, 'rare' => 5]. */
    public static function rarity(SeededRandom $rng, array $weights): string
    {
        $keys = array_keys($weights);
        return $keys[$rng->weightedIndex(array_values($weights))];
    }

    /** Picks 'gear', 'card' or 'den' from the weights of an area. */
    public static function kind(SeededRandom $rng, array $weights): string
    {
        $keys = array_keys($weights);
        return $keys[$rng->weightedIndex(array_values($weights))];
    }

    /** After 12 explorations without a Rare, the next one is guaranteed to give a Rare. */
    public static function mustBeRare(int $pity, int $pityAfter): bool
    {
        return $pity >= $pityAfter;
    }

    /** The pity counter after an exploration: a Rare resets it, anything else adds one. */
    public static function nextPity(int $pity, bool $gotRare): int
    {
        return $gotRare ? 0 : $pity + 1;
    }

    /** The rarity above this one (or null for rare). */
    public static function nextRarity(string $rarity): ?string
    {
        return ['common' => 'uncommon', 'uncommon' => 'rare'][$rarity] ?? null;
    }

    /** If no item of a rarity exists, try the lower ones: rare, then uncommon, then common. */
    public static function fallbacks(string $rarity): array
    {
        return ['rare' => ['rare', 'uncommon', 'common'], 'uncommon' => ['uncommon', 'common'], 'common' => ['common']][$rarity] ?? ['common'];
    }
}
