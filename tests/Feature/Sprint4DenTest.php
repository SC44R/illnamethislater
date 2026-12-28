<?php

namespace Tests\Feature;

use App\Models\Cause;
use App\Models\DenItem;
use App\Models\Task;
use App\Models\User;
use App\Models\UserDenItem;
use App\Services\BacklogService;
use App\Services\DenService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F17: den items placed in slots give passive bonuses. */
class Sprint4DenTest extends TestCase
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

    private function item(string $code, ?int $owner = null): UserDenItem
    {
        return UserDenItem::firstOrCreate(['user_id' => $owner ?? $this->user->id, 'den_item_id' => DenItem::where('code', $code)->value('id')]);
    }

    private function stats(): array
    {
        return app(StatsService::class)->compute($this->user->refresh());
    }

    public function test_slots_follow_the_level(): void
    {
        foreach ([1 => 4, 3 => 5, 5 => 6, 7 => 7, 9 => 8, 10 => 8] as $level => $slots) {
            $this->user->forceFill(['level' => $level]);
            $this->assertSame($slots, app(DenService::class)->slotCount($this->user), "level $level");
        }
        $this->user->forceFill(['level' => 1]);
        $this->postJson('/den/place', ['id' => $this->item('lamp')->id, 'slot' => 4])->assertStatus(422)->assertJson(['error' => 'slot_locked']);
    }

    public function test_one_item_per_slot_and_only_your_own_items(): void
    {
        $this->postJson('/den/place', ['id' => $this->item('lamp')->id, 'slot' => 0])->assertOk();
        $this->postJson('/den/place', ['id' => $this->item('plant')->id, 'slot' => 0])->assertStatus(422)->assertJson(['error' => 'slot_taken']);
        $other = User::create(['name' => 'O', 'email' => 'o@example.com', 'password' => 'secret123']);
        $this->postJson('/den/place', ['id' => $this->item('rug', $other->id)->id, 'slot' => 1])->assertStatus(422)->assertJson(['error' => 'den_not_owned']);
    }

    public function test_removing_an_item_removes_its_bonus(): void
    {
        $before = $this->stats();
        $lamp = $this->item('lamp');
        $plant = $this->item('plant');
        $this->assertSame($before['focus_max'], $this->stats()['focus_max'], 'owned but not placed gives nothing');
        $this->postJson('/den/place', ['id' => $lamp->id, 'slot' => 0])->assertOk();
        $this->postJson('/den/place', ['id' => $plant->id, 'slot' => 1])->assertOk();
        $this->assertSame($before['focus_max'] + 5, $this->stats()['focus_max']);
        $this->assertSame($before['calm'] + 1, $this->stats()['calm']);
        $this->postJson('/den/remove', ['id' => $lamp->id])->assertOk();
        $this->assertSame($before['focus_max'], $this->stats()['focus_max']);
    }

    public function test_the_tidy_desk_lowers_the_backlog_and_the_bookshelf_raises_xp(): void
    {
        for ($i = 0; $i < 6; $i++) {
            Task::create(['user_id' => $this->user->id, 'title' => 'Late', 'type' => 'practice', 'size' => 'small', 'difficulty' => 1,
                'due_date' => '2026-01-01', 'cause_id' => Cause::first()->id, 'status' => 'overdue', 'minigame' => 'beat_click']);
        }
        $before = app(BacklogService::class)->penalty($this->user);
        $this->postJson('/den/place', ['id' => $this->item('tidy_desk')->id, 'slot' => 0])->assertOk();
        $this->assertSame($before - 1, app(BacklogService::class)->penalty($this->user));
        $this->assertSame($before - 1, $this->getJson('/state')->json('backlog.penalty'));

        $this->assertSame(100, app(DenService::class)->boostXp($this->user, 100));
        $this->postJson('/den/place', ['id' => $this->item('bookshelf')->id, 'slot' => 1])->assertOk();
        $this->assertSame(110, app(DenService::class)->boostXp($this->user, 100));
    }
}
