<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Cause;
use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;
use App\Models\UserCard;
use App\Services\DiceService;
use App\Services\StatsService;
use App\Support\SkillMath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F16: card levels, the skill tree perks and the chain bonus. */
class Sprint4SkillTreeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::create(['name' => 'Tester', 'email' => 'tester@example.com', 'password' => 'secret123']);
        $this->user->forceFill(['game_date' => '2026-01-10'])->save();
        $this->actingAs($this->user)->postJson('/character', ['type_id' => 1])->assertOk();
        $this->user->refresh();
    }

    private function card(string $code): UserCard
    {
        return UserCard::firstOrCreate(['user_id' => $this->user->id, 'card_id' => Card::where('code', $code)->value('id')], ['level' => 1]);
    }

    private function points(int $n): void
    {
        $this->user->forceFill(['skill_points' => $n])->save();
    }

    private function modifier(string $code, array $ids = []): int
    {
        $task = Task::create(['user_id' => $this->user->id, 'title' => 'Study', 'type' => 'practice', 'size' => 'small', 'difficulty' => 1,
            'due_date' => '2026-01-14', 'cause_id' => Cause::first()->id, 'status' => 'open', 'minigame' => 'beat_click']);
        $preview = app(DiceService::class)->preview($this->user->refresh(), $task, $ids);
        return collect($preview['modifiers'])->firstWhere('code', $code)['value'];
    }

    public function test_chain_bonus_follows_the_branch_order(): void
    {
        $this->assertSame(0, SkillMath::chainBonus(['Starting']));
        $this->assertSame(1, SkillMath::chainBonus(['Starting', 'Sustaining']));
        $this->assertSame(1, SkillMath::chainBonus(['Sustaining', 'Recovering']));
        $this->assertSame(2, SkillMath::chainBonus(['Starting', 'Sustaining', 'Recovering']));
        $this->assertSame(0, SkillMath::chainBonus(['Recovering', 'Sustaining', 'Starting']));
        $this->assertSame(0, SkillMath::chainBonus(['Starting', 'Starter', 'Sustaining']));
    }

    public function test_the_order_of_the_played_cards_changes_the_chain(): void
    {
        $this->user->forceFill(['level' => 8])->save();
        $a = $this->card('five_minute_start');
        $b = $this->card('timer_sprint');
        $a->update(['in_hand' => true, 'slot_index' => 0]);
        $b->update(['in_hand' => true, 'slot_index' => 1]);
        $this->assertSame(1, $this->modifier('chain', [$a->id, $b->id]));
        $this->assertSame(0, $this->modifier('chain', [$b->id, $a->id]));
    }

    public function test_levelling_costs_a_point_and_points_never_go_negative(): void
    {
        $c = $this->card('timer_sprint');
        $this->postJson('/skills/level', ['id' => $c->id])->assertStatus(422)->assertJson(['error' => 'no_skill_points']);
        $this->points(1);
        $this->postJson('/skills/level', ['id' => $c->id])->assertOk()->assertJson(['level' => 2, 'skill_points' => 0]);
        $this->postJson('/skills/level', ['id' => $c->id])->assertStatus(422);
        $this->assertSame(0, (int) $this->user->refresh()->skill_points);
    }

    public function test_max_level_is_five_and_the_control_card_cannot_level(): void
    {
        $this->points(10);
        $c = $this->card('timer_sprint');
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/skills/level', ['id' => $c->id])->assertOk();
        }
        $this->postJson('/skills/level', ['id' => $c->id])->assertStatus(422)->assertJson(['error' => 'card_max_level']);
        $this->postJson('/skills/level', ['id' => $this->card('sheer_willpower')->id])->assertStatus(422)->assertJson(['error' => 'card_cannot_level']);
        $this->assertSame(6, (int) $this->user->refresh()->skill_points);
    }

    public function test_someone_elses_card_cannot_be_levelled(): void
    {
        $other = User::create(['name' => 'O', 'email' => 'o@example.com', 'password' => 'secret123']);
        $theirs = UserCard::create(['user_id' => $other->id, 'card_id' => Card::first()->id, 'level' => 1]);
        $this->points(3);
        $this->postJson('/skills/level', ['id' => $theirs->id])->assertStatus(422)->assertJson(['error' => 'card_not_owned']);
    }

    public function test_a_perk_unlocks_at_five_points_in_one_branch(): void
    {
        $focus = app(StatsService::class)->compute($this->user)['focus_max'];
        $this->card('timer_sprint')->update(['level' => 5]);                  // 4 points in Sustaining
        $this->assertSame($focus, app(StatsService::class)->compute($this->user)['focus_max']);
        $this->card('parking_lot')->update(['level' => 2]);                   // 5th point
        $this->assertSame($focus + 10, app(StatsService::class)->compute($this->user)['focus_max']);
        $tree = collect($this->getJson('/state')->json('tree.branches'))->keyBy('branch');
        $this->assertTrue($tree['Sustaining']['perk']);
        $this->assertFalse($tree['Starting']['perk']);
    }

    public function test_the_recovering_perk_brings_the_lucky_break_earlier(): void
    {
        $this->user->forceFill(['slip_streak' => 1])->save();
        $this->assertSame(0, $this->modifier('pity'));
        $this->card('kind_reset')->update(['level' => 5]);
        $this->card('fuel_up')->update(['level' => 2]);
        $this->assertSame(4, $this->modifier('pity'));
    }

    public function test_the_starting_perk_adds_to_the_roll_only_with_a_starting_card(): void
    {
        $a = $this->card('five_minute_start');
        $a->update(['in_hand' => true, 'slot_index' => 0, 'level' => 5]);
        $this->card('good_enough_draft')->update(['level' => 2]);
        $this->assertSame(1, $this->modifier('perk', [$a->id]));
        $this->assertSame(0, $this->modifier('perk'));
    }
}
