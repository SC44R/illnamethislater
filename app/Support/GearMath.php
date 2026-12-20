<?php

namespace App\Support;

/** Pure gear maths (no database): adds up the equipped gear and its set bonuses. */
class GearMath
{
    public const STATS = ['willpower', 'focus', 'calm', 'drive'];

    /** The stat that an upgrade level improves: the first stat the item has, otherwise its luck. */
    public static function mainStat(array $item): string
    {
        foreach (self::STATS as $stat) {
            if (($item[$stat] ?? 0) > 0) {
                return $stat;
            }
        }
        return 'luck';
    }

    /**
     * $items = the equipped gear, each with willpower, focus, calm, drive, luck, window_ms, effect_code, set_code, upgrade_level.
     * $sets  = [code => ['bonus2' => [...], 'bonus4' => [...]]].
     * Each upgrade level adds +1 to the item's main stat. A set gives bonus2 with 2 pieces and bonus4 with 4 pieces.
     */
    public static function totals(array $items, array $sets): array
    {
        $t = ['willpower' => 0, 'focus' => 0, 'calm' => 0, 'drive' => 0, 'luck' => 0, 'window_ms' => 0, 'forgive' => false, 'space_damage_reduction' => 0, 'set_pieces' => []];

        foreach ($items as $item) {
            foreach ([...self::STATS, 'luck', 'window_ms'] as $key) {
                $t[$key] += (int) ($item[$key] ?? 0);
            }
            $t[self::mainStat($item)] += (int) ($item['upgrade_level'] ?? 0);
            if (($item['effect_code'] ?? null) === 'space_damage_1') {
                $t['space_damage_reduction'] += 1;
            }
            if (!empty($item['set_code'])) {
                $t['set_pieces'][$item['set_code']] = ($t['set_pieces'][$item['set_code']] ?? 0) + 1;
            }
        }

        foreach ($t['set_pieces'] as $code => $count) {
            foreach (array_filter([2 => $sets[$code]['bonus2'] ?? [], 4 => $sets[$code]['bonus4'] ?? []], fn ($b, $need) => $count >= $need, ARRAY_FILTER_USE_BOTH) as $bonus) {
                foreach ($bonus as $key => $value) {
                    if ($key === 'forgive') {
                        $t['forgive'] = true;
                    } else {
                        $t[$key] += (int) $value;
                    }
                }
            }
        }
        return $t;
    }
}
