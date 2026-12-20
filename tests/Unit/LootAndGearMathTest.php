<?php

namespace Tests\Unit;

use App\Support\GearMath;
use App\Support\LootMath;
use App\Support\SeededRandom;
use PHPUnit\Framework\TestCase;

class LootAndGearMathTest extends TestCase
{
    public function test_rarity_rolls_match_the_weights_over_many_rolls(): void
    {
        $rng = new SeededRandom(2026);
        $count = ['common' => 0, 'uncommon' => 0, 'rare' => 0];
        for ($i = 0; $i < 10000; $i++) {
            $count[LootMath::rarity($rng, ['common' => 70, 'uncommon' => 25, 'rare' => 5])]++;
        }
        $this->assertEqualsWithDelta(7000, $count['common'], 250);
        $this->assertEqualsWithDelta(2500, $count['uncommon'], 250);
        $this->assertEqualsWithDelta(500, $count['rare'], 120);
    }

    public function test_kind_rolls_follow_the_area_weights(): void
    {
        $rng = new SeededRandom(7);
        $count = ['gear' => 0, 'card' => 0, 'den' => 0];
        for ($i = 0; $i < 6000; $i++) {
            $count[LootMath::kind($rng, ['gear' => 60, 'card' => 30, 'den' => 10])]++;
        }
        $this->assertEqualsWithDelta(3600, $count['gear'], 200);
        $this->assertEqualsWithDelta(600, $count['den'], 120);
    }

    public function test_pity_fires_after_twelve_explorations_without_a_rare(): void
    {
        $this->assertFalse(LootMath::mustBeRare(11, 12));
        $this->assertTrue(LootMath::mustBeRare(12, 12));
        $this->assertSame(12, LootMath::nextPity(11, false));
        $this->assertSame(0, LootMath::nextPity(11, true));
        $this->assertSame(0, LootMath::nextPity(12, true));
    }

    public function test_rarity_steps_and_fallbacks(): void
    {
        $this->assertSame('uncommon', LootMath::nextRarity('common'));
        $this->assertSame('rare', LootMath::nextRarity('uncommon'));
        $this->assertNull(LootMath::nextRarity('rare'));
        $this->assertSame(['rare', 'uncommon', 'common'], LootMath::fallbacks('rare'));
    }

    private array $sets = [
        'library' => ['bonus2' => ['calm' => 2], 'bonus4' => ['forgive' => 1]],
        'sprint' => ['bonus2' => ['drive' => 2], 'bonus4' => ['luck' => 1]],
    ];

    private function item(array $o = []): array
    {
        return $o + ['willpower' => 0, 'focus' => 0, 'calm' => 0, 'drive' => 0, 'luck' => 0, 'window_ms' => 0, 'effect_code' => null, 'set_code' => null, 'upgrade_level' => 0];
    }

    public function test_gear_adds_up(): void
    {
        $t = GearMath::totals([$this->item(['willpower' => 2, 'luck' => 1]), $this->item(['calm' => 1, 'window_ms' => 1000])], $this->sets);
        $this->assertSame(2, $t['willpower']);
        $this->assertSame(1, $t['calm']);
        $this->assertSame(1, $t['luck']);
        $this->assertSame(1000, $t['window_ms']);
        $this->assertFalse($t['forgive']);
    }

    public function test_an_upgrade_level_adds_one_to_the_main_stat(): void
    {
        $this->assertSame('calm', GearMath::mainStat($this->item(['calm' => 2, 'drive' => 1])));
        $this->assertSame('luck', GearMath::mainStat($this->item(['luck' => 1])));
        $t = GearMath::totals([$this->item(['calm' => 2, 'upgrade_level' => 3])], $this->sets);
        $this->assertSame(5, $t['calm']);
    }

    public function test_set_bonus_at_one_two_three_and_four_pieces(): void
    {
        $lib = fn () => $this->item(['set_code' => 'library']);
        $this->assertSame(0, GearMath::totals([$lib()], $this->sets)['calm']);                          // 1 piece
        $this->assertSame(2, GearMath::totals([$lib(), $lib()], $this->sets)['calm']);                  // 2 pieces: +2 Calm
        $three = GearMath::totals([$lib(), $lib(), $lib()], $this->sets);
        $this->assertSame(2, $three['calm']);
        $this->assertFalse($three['forgive']);                                                          // 3 pieces: no 4-piece bonus
        $four = GearMath::totals([$lib(), $lib(), $lib(), $lib()], $this->sets);
        $this->assertTrue($four['forgive']);                                                            // 4 pieces: forgiven
        $this->assertSame(4, $four['set_pieces']['library']);
    }

    public function test_quiet_headphones_reduce_noise_damage(): void
    {
        $t = GearMath::totals([$this->item(['effect_code' => 'space_damage_1'])], $this->sets);
        $this->assertSame(1, $t['space_damage_reduction']);
    }
}
