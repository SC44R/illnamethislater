<?php

namespace Tests\Unit;

use App\Support\FocusTunerRules;
use App\Support\MemoryMatchRules;
use App\Support\SeededRandom;
use PHPUnit\Framework\TestCase;

class MinigameRulesTest extends TestCase
{
    public function test_focus_tuner_stage_gives_points_and_clears_at_the_target(): void
    {
        $s = ['points' => 0, 'target' => 20];
        $s = FocusTunerRules::applyRound($s, 'STAGE', ['stage_points' => 10]);
        $this->assertFalse(FocusTunerRules::isCleared($s));
        $s = FocusTunerRules::applyRound($s, 'STAGE', ['stage_points' => 10]);
        $this->assertTrue(FocusTunerRules::isCleared($s));
    }

    public function test_angle_distance_wraps_around_360(): void
    {
        $this->assertEquals(20, FocusTunerRules::angleDistance(350, 10));
        $this->assertEquals(180, FocusTunerRules::angleDistance(0, 180));
        $this->assertEquals(0, FocusTunerRules::angleDistance(90, 90));
    }

    public function test_stages_are_repeatable_and_spaced(): void
    {
        $params = ['window' => 10, 'falloff' => 80, 'wobble' => 2.6, 'holdMs' => 1800, 'decoys' => 2];
        $a = FocusTunerRules::stages(5, $params, new SeededRandom(77));
        $b = FocusTunerRules::stages(5, $params, new SeededRandom(77));
        $this->assertSame($a, $b);
        for ($i = 1; $i < 5; $i++) {
            $this->assertGreaterThanOrEqual(40, FocusTunerRules::angleDistance($a[$i]['sweet'], $a[$i - 1]['sweet']));
        }
        foreach ($a as $stage) {
            $this->assertCount(2, $stage['decoys']);
            foreach ($stage['decoys'] as $d) {
                $this->assertGreaterThanOrEqual(60, FocusTunerRules::angleDistance($d, $stage['sweet']));
            }
        }
    }

    public function test_no_decoys_on_difficulty_one(): void
    {
        $stages = FocusTunerRules::stages(3, ['window' => 24, 'falloff' => 100, 'wobble' => 0.8, 'holdMs' => 1200, 'decoys' => 0], new SeededRandom(1));
        foreach ($stages as $s) {
            $this->assertSame([], $s['decoys']);
        }
    }

    public function test_memory_match_points_mismatches_and_clear(): void
    {
        $c = ['pair_points' => 10];
        $s = ['points' => 0, 'target' => 20, 'extra' => 0];
        $s = MemoryMatchRules::applyRound($s, 'MISMATCH', $c);
        $this->assertSame(1, $s['extra']);
        $s = MemoryMatchRules::applyRound($s, 'MATCH', $c);
        $s = MemoryMatchRules::applyRound($s, 'MATCH', $c);
        $this->assertTrue(MemoryMatchRules::isCleared($s));
        $s = MemoryMatchRules::applyRound($s, 'MATCH', $c);          // extra matches cannot go past the target
        $this->assertSame(20, $s['points']);
    }

    public function test_flip_budget_stars(): void
    {
        $this->assertSame(3, MemoryMatchRules::flipStars(12, 6));    // 6 pairs, budget 12 tries
        $this->assertSame(2, MemoryMatchRules::flipStars(13, 6));
        $this->assertSame(2, MemoryMatchRules::flipStars(18, 6));
        $this->assertSame(1, MemoryMatchRules::flipStars(19, 6));
    }

    public function test_memory_layout_has_every_pair_twice_and_repeats_with_the_seed(): void
    {
        $pairs = [['7 x 8', '56'], ['HTML', 'Page structure'], ['H2O', 'Water']];
        $a = MemoryMatchRules::layout($pairs, 2, new SeededRandom(5));
        $b = MemoryMatchRules::layout($pairs, 2, new SeededRandom(5));
        $this->assertSame($a, $b);
        $this->assertCount(6, $a['cards']);
        $counts = array_count_values(array_column($a['cards'], 'pair'));
        $this->assertSame([2, 2, 2], array_values($counts));
        $this->assertCount(2, $a['locked']);
        $this->assertCount(2, array_unique($a['locked']));
        foreach ($a['cards'] as $i => $card) {
            $this->assertSame($i, $card['id']);
        }
    }
}
