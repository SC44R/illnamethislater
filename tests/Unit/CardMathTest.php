<?php

namespace Tests\Unit;

use App\Support\CardMath;
use PHPUnit\Framework\TestCase;

class CardMathTest extends TestCase
{
    private array $table = ['Extremely Effective' => 4, 'Effective' => 2, 'Neutral' => 1, 'Not effective' => -2, 'No effect' => 0];

    public function test_grades_turn_into_the_modifiers_of_the_design(): void
    {
        $this->assertSame(4, CardMath::gradeModifier('Extremely Effective', $this->table));
        $this->assertSame(2, CardMath::gradeModifier('Effective', $this->table));
        $this->assertSame(1, CardMath::gradeModifier('Neutral', $this->table));
        $this->assertSame(-2, CardMath::gradeModifier('Not effective', $this->table));
        $this->assertSame(0, CardMath::gradeModifier('No effect', $this->table));
        $this->assertSame(0, CardMath::gradeModifier('Something else', $this->table));
    }

    public function test_card_level_adds_a_bonus_at_3_and_5_only_for_effective_cards(): void
    {
        $this->assertSame(0, CardMath::levelBonus(1, 'Effective'));
        $this->assertSame(0, CardMath::levelBonus(2, 'Effective'));
        $this->assertSame(1, CardMath::levelBonus(3, 'Effective'));
        $this->assertSame(1, CardMath::levelBonus(4, 'Extremely Effective'));
        $this->assertSame(2, CardMath::levelBonus(5, 'Extremely Effective'));
        $this->assertSame(0, CardMath::levelBonus(5, 'Neutral'));
        $this->assertSame(0, CardMath::levelBonus(5, 'Not effective'));
    }

    public function test_full_card_modifier(): void
    {
        $this->assertSame(6, CardMath::cardModifier('Extremely Effective', 5, $this->table));   // 4 + 2
        $this->assertSame(3, CardMath::cardModifier('Effective', 3, $this->table));             // 2 + 1
        $this->assertSame(-2, CardMath::cardModifier('Not effective', 5, $this->table));
    }

    public function test_hand_size_by_level(): void
    {
        $levels = [1 => 3, 4 => 4, 8 => 5];
        $this->assertSame(3, CardMath::handSlots(1, $levels));
        $this->assertSame(3, CardMath::handSlots(3, $levels));
        $this->assertSame(4, CardMath::handSlots(4, $levels));
        $this->assertSame(4, CardMath::handSlots(7, $levels));
        $this->assertSame(5, CardMath::handSlots(8, $levels));
        $this->assertSame(5, CardMath::handSlots(10, $levels));
    }

    public function test_cooldown_blocks_the_next_two_rolls(): void
    {
        $until = CardMath::cooldownUntil(5, 2);          // played in roll 5
        $this->assertFalse(CardMath::isAvailable($until, 6));
        $this->assertFalse(CardMath::isAvailable($until, 7));
        $this->assertTrue(CardMath::isAvailable($until, 8));
        $this->assertTrue(CardMath::isAvailable(0, 1));  // never played
    }
}
