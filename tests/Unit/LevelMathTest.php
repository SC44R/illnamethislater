<?php

namespace Tests\Unit;

use App\Support\LevelMath;
use App\Support\Rewards;
use PHPUnit\Framework\TestCase;

class LevelMathTest extends TestCase
{
    public function test_the_curve_is_60_plus_40_times_the_level(): void
    {
        $this->assertSame(100, LevelMath::xpToNext(1));
        $this->assertSame(140, LevelMath::xpToNext(2));
        $this->assertSame(460, LevelMath::xpToNext(10));
    }

    public function test_exactly_enough_xp_levels_up_and_resets_the_progress(): void
    {
        $r = LevelMath::apply(1, 60, 40);
        $this->assertSame(['level' => 2, 'xp' => 0, 'levels_gained' => 1], $r);
    }

    public function test_one_xp_short_does_not_level_up(): void
    {
        $r = LevelMath::apply(1, 0, 99);
        $this->assertSame(['level' => 1, 'xp' => 99, 'levels_gained' => 0], $r);
    }

    public function test_leftover_xp_carries_over(): void
    {
        $r = LevelMath::apply(1, 90, 30);               // 120 total, 100 needed
        $this->assertSame(2, $r['level']);
        $this->assertSame(20, $r['xp']);
    }

    public function test_a_big_gain_can_give_several_levels(): void
    {
        $r = LevelMath::apply(1, 0, 100 + 140 + 180 + 5);    // levels 1, 2 and 3 completed
        $this->assertSame(4, $r['level']);
        $this->assertSame(3, $r['levels_gained']);
        $this->assertSame(5, $r['xp']);
    }

    public function test_xp_stops_at_the_level_cap(): void
    {
        $this->assertSame(['level' => 10, 'xp' => 0, 'levels_gained' => 0], LevelMath::apply(10, 0, 500));
        $r = LevelMath::apply(9, 0, 100000);
        $this->assertSame(10, $r['level']);
        $this->assertSame(0, $r['xp']);
        $this->assertSame(1, $r['levels_gained']);
    }

    public function test_xp_of_a_cleared_task(): void
    {
        $c = ['diff2' => 1.2, 'diff3' => 1.5, 'star2' => 1.15, 'star3' => 1.3];
        $this->assertSame(20, Rewards::xp(20, 1, 1, $c));
        $this->assertSame(26, Rewards::xp(20, 1, 3, $c));      // 20 x 1.0 x 1.3
        $this->assertSame(24, Rewards::xp(20, 2, 1, $c));      // 20 x 1.2
        $this->assertSame(117, Rewards::xp(60, 3, 3, $c));     // 60 x 1.5 x 1.3
    }
}
