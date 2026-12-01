<?php

namespace App\Support;

/** Scoring and layout rules for the Memory Match minigame (pure maths). */
class MemoryMatchRules
{
    /** 'MATCH' = a pair was found (points). 'MISMATCH' = a wrong try (counted for the star budget, capped). */
    public static function applyRound(array $s, string $result, array $c): array
    {
        $result = strtoupper($result);
        if ($result === 'MATCH') {
            $s['points'] = min($s['target'], $s['points'] + $c['pair_points']);
        } elseif ($result === 'MISMATCH') {
            $s['extra'] = min(250, $s['extra'] + 1);
        }
        return $s;
    }

    public static function isCleared(array $s): bool
    {
        return $s['points'] >= $s['target'];
    }

    /** Star limit from the number of tries (a try = two cards flipped). Finishing in pairs x 2 tries or fewer keeps 3 stars. */
    public static function flipStars(int $tries, int $pairs, int $budget3 = 2, int $budget2 = 3): int
    {
        if ($tries <= $pairs * $budget3) {
            return 3;
        }
        return $tries <= $pairs * $budget2 ? 2 : 1;
    }

    /**
     * Builds the card list. $pairs = [[textA, textB], ...] (already in the order you want to use them).
     * Returns cards [{id, pair, text}] shuffled with the seed, and the ids of the cards that start locked.
     */
    public static function layout(array $pairs, int $locked, SeededRandom $rng): array
    {
        $cards = [];
        foreach ($pairs as $i => [$a, $b]) {
            $cards[] = ['pair' => $i, 'text' => $a];
            $cards[] = ['pair' => $i, 'text' => $b];
        }
        for ($i = count($cards) - 1; $i > 0; $i--) {          // Fisher-Yates shuffle
            $j = $rng->int(0, $i);
            [$cards[$i], $cards[$j]] = [$cards[$j], $cards[$i]];
        }
        foreach ($cards as $id => &$card) {
            $card['id'] = $id;
        }
        unset($card);

        $lockedIds = [];
        $ids = array_keys($cards);
        for ($k = 0; $k < min($locked, count($ids)); $k++) {
            $pick = $rng->int(0, count($ids) - 1);
            $lockedIds[] = $ids[$pick];
            array_splice($ids, $pick, 1);
        }
        return ['cards' => $cards, 'locked' => $lockedIds];
    }
}
