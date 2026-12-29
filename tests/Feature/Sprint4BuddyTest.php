<?php

namespace Tests\Feature;

use App\Models\Cause;
use App\Models\Iou;
use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;
use App\Services\DiceService;
use App\Services\NudgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F18: buddies, cheers, the Encouraged buff and IOUs. */
class Sprint4BuddyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $friend;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = $this->player('me@example.com');
        $this->friend = $this->player('sam@example.com');
    }

    private function player(string $email): User
    {
        $u = User::create(['name' => strtok($email, '@'), 'email' => $email, 'password' => 'secret123']);
        $u->forceFill(['game_date' => '2026-01-10', 'procrastinator_type_id' => 1])->save();
        return $u->refresh();
    }

    private function befriend(): void
    {
        app(NudgeService::class)->request($this->user, $this->friend->email);
        app(NudgeService::class)->request($this->friend, $this->user->email);
    }

    private function task(User $u): Task
    {
        return Task::create(['user_id' => $u->id, 'title' => 'Secret title', 'type' => 'practice', 'size' => 'small', 'difficulty' => 1,
            'due_date' => '2026-01-14', 'cause_id' => Cause::first()->id, 'status' => 'open', 'minigame' => 'beat_click']);
    }

    private function mod(User $u, Task $t, string $code): int
    {
        return collect(app(DiceService::class)->preview($u->refresh(), $t)['modifiers'])->firstWhere('code', $code)['value'];
    }

    /** Rolls fresh sessions until the band is Flow (a natural 20 is found by trying seeds). */
    private function rollFlow(): array
    {
        for ($seed = 1; $seed <= 400; $seed++) {
            $task = $this->task($this->user);
            $session = TaskSession::create(['user_id' => $this->user->id, 'task_id' => $task->id, 'minigame' => 'beat_click', 'seed' => $seed,
                'game_date' => '2026-01-10', 'block_index' => 1, 'state' => 'prep']);
            if (app(DiceService::class)->roll($session)['band'] === 'flow') {
                $r = $this->actingAs($this->user)->postJson("/sessions/{$session->id}/roll")->assertOk()->json();
                return [$task->refresh(), $r];
            }
            $session->delete();
        }
        $this->fail('no flow seed');
    }

    public function test_requests_need_to_be_accepted_and_only_friends_can_cheer(): void
    {
        $this->actingAs($this->user)->postJson('/buddy/request', ['email' => $this->friend->email])->assertOk()->assertJson(['status' => 'pending']);
        $cheer = ['friend_id' => $this->friend->id, 'icon' => 'heart'];
        $this->postJson('/buddy/cheer', $cheer)->assertStatus(422)->assertJson(['error' => 'not_friends']);
        $request = $this->actingAs($this->friend)->getJson('/state')->json('buddy.requests.0');
        $this->actingAs($this->user)->postJson('/buddy/respond', ['id' => $request['id'], 'accept' => true])->assertStatus(422);
        $this->actingAs($this->friend)->postJson('/buddy/respond', ['id' => $request['id'], 'accept' => true])->assertOk();
        $this->actingAs($this->user)->postJson('/buddy/cheer', $cheer)->assertOk();
        $this->postJson('/buddy/request', ['email' => $this->user->email])->assertStatus(422)->assertJson(['error' => 'cannot_befriend_self']);
        $this->postJson('/buddy/request', ['email' => 'nobody@example.com'])->assertStatus(422);
    }

    public function test_one_cheer_per_task_per_day(): void
    {
        $this->befriend();
        $a = $this->task($this->friend);
        $b = $this->task($this->friend);
        $send = fn (Task $t) => $this->actingAs($this->user)->postJson('/buddy/cheer', ['friend_id' => $this->friend->id, 'icon' => 'star', 'task_id' => $t->id]);
        $send($a)->assertOk();
        $send($a)->assertStatus(422)->assertJson(['error' => 'already_cheered']);
        $send($b)->assertOk();
        $this->friend->forceFill(['game_date' => '2026-01-11'])->save();
        $send($a)->assertOk();
        $send($this->task($this->user))->assertStatus(422)->assertJson(['error' => 'task_not_available']);
    }

    public function test_the_buff_works_on_its_task_once(): void
    {
        $this->befriend();
        $task = $this->task($this->user);
        $other = $this->task($this->user);
        app(NudgeService::class)->cheer($this->friend, $this->user->id, 'flame', $task->id);
        $this->assertSame(2, $this->mod($this->user, $task, 'buff'));
        $this->assertSame(0, $this->mod($this->user, $other, 'buff'));
        $session = TaskSession::create(['user_id' => $this->user->id, 'task_id' => $task->id, 'minigame' => 'beat_click', 'seed' => 5,
            'game_date' => '2026-01-10', 'block_index' => 1, 'state' => 'prep']);
        $this->actingAs($this->user)->postJson("/sessions/{$session->id}/roll")->assertOk();
        $this->assertSame(0, $this->mod($this->user, $task, 'buff'));
    }

    public function test_flow_without_a_buddy_is_task_cancelled(): void
    {
        [$task, $r] = $this->rollFlow();
        $this->assertSame('task_cancelled', $r['outcome']['scene']);
        $this->assertSame('cancelled', $task->status);
        $this->assertSame(0, Iou::count());
    }

    public function test_a_buddy_completes_the_task_and_a_cheer_pays_the_iou_back(): void
    {
        $this->befriend();
        [$task, $r] = $this->rollFlow();
        $this->assertSame('friend_completed', $r['outcome']['scene']);
        $this->assertSame('sam', $r['outcome']['summary']['results']['xp_info']['friend']);
        $this->assertSame('done', $task->status);
        $next = $this->task($this->user);
        $this->assertSame(-2, $this->mod($this->user, $next, 'iou'));
        $this->actingAs($this->user)->postJson('/buddy/cheer', ['friend_id' => $this->friend->id, 'icon' => 'hand'])->assertOk()->assertJson(['iou_cleared' => true]);
        $this->assertSame(0, $this->mod($this->user, $next, 'iou'));
    }

    public function test_an_iou_can_be_paid_back_after_todays_cheer_was_already_sent(): void
    {
        $this->befriend();
        $send = fn () => $this->actingAs($this->user)->postJson('/buddy/cheer', ['friend_id' => $this->friend->id, 'icon' => 'heart']);
        $send()->assertOk();
        app(NudgeService::class)->owe($this->user, $this->friend);
        $send()->assertOk()->assertJson(['iou_cleared' => true]);
        $send()->assertStatus(422)->assertJson(['error' => 'already_cheered']);
    }

    public function test_friends_never_see_task_titles(): void
    {
        $this->befriend();
        $task = $this->task($this->friend);
        $this->actingAs($this->friend)->getJson('/state');
        $this->postJson('/planner/blocks', ['block_index' => 1, 'kind' => 'task', 'task_id' => $task->id])->assertOk();
        $buddy = $this->actingAs($this->user)->getJson('/state')->json('buddy');
        $this->assertSame($task->id, $buddy['friends'][0]['tasks'][0]['id']);
        $this->assertStringNotContainsString('Secret title', json_encode($buddy));
    }
}
