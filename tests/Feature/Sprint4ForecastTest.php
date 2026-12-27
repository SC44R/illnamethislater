<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Cause;
use App\Models\Task;
use App\Models\User;
use App\Models\UserCard;
use App\Services\ForecastService;
use App\Support\Balance;
use App\Support\Complication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** F20: complications and the daily forecast. */
class Sprint4ForecastTest extends TestCase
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

    private function chance(int $n): void
    {
        DB::table('balance_config')->where('config_key', 'complication.chance')->update(['config_value' => (string) $n]);
        Balance::flush();
    }

    private function start(): array
    {
        $task = Task::create(['user_id' => $this->user->id, 'title' => 'Study', 'type' => 'practice', 'size' => 'small', 'difficulty' => 1,
            'due_date' => '2026-01-14', 'cause_id' => Cause::orderBy('id')->value('id'), 'status' => 'open', 'minigame' => 'beat_click']);
        $this->postJson('/planner/blocks', ['block_index' => 1, 'kind' => 'task', 'task_id' => $task->id])->assertOk();
        return $this->postJson('/blocks/1/start')->assertOk()->json();
    }

    public function test_the_chance_matches_the_setting(): void
    {
        foreach ([0 => 0, 25 => 25, 100 => 100] as $chance => $percent) {
            $hits = 0;
            for ($task = 1; $task <= 4000; $task++) {
                $hits += Complication::pick(1, $task, '2026-01-10', $chance, [2, 3, 4]) ? 1 : 0;
            }
            $this->assertEqualsWithDelta($percent, $hits / 40, 3);
        }
    }

    public function test_restarting_does_not_change_the_complication(): void
    {
        $this->chance(100);
        $first = $this->start();
        $this->assertNotNull($first['complication_cause_id']);
        $this->assertNotSame($first['cause_id'], $first['complication_cause_id']);
        $this->postJson("/sessions/{$first['session_id']}/abandon")->assertOk();
        $again = $this->postJson('/blocks/1/start')->assertOk()->json();
        $this->assertSame($first['complication_cause_id'], $again['complication_cause_id']);
    }

    public function test_the_second_cause_changes_what_a_card_is_worth_and_teaches_both(): void
    {
        $this->chance(100);
        $data = $this->start();
        $card = Card::where('code', 'five_minute_start')->first();
        $own = UserCard::where('user_id', $this->user->id)->where('card_id', $card->id)->first();
        // force two very different grades so the average is easy to check
        DB::table('card_effectiveness')->where('card_id', $card->id)->where('cause_id', $data['cause_id'])->update(['grade' => 'Extremely Effective']);
        DB::table('card_effectiveness')->where('card_id', $card->id)->where('cause_id', $data['complication_cause_id'])->update(['grade' => 'No effect']);

        $r = $this->postJson("/sessions/{$data['session_id']}/roll", ['card_ids' => [$own->id]])->assertOk()->json();
        $cards = collect($r['roll']['modifiers'])->firstWhere('code', 'cards');
        $this->assertSame(2, $cards['value']);                                   // (4 + 0) / 2
        $this->assertCount(2, $r['outcome']['reveal']);
        $this->assertSame(2, DB::table('card_knowledge')->where('user_id', $this->user->id)->count());
    }

    public function test_the_forecast_follows_the_scheduler_weights(): void
    {
        $all = app(ForecastService::class)->chances($this->user);
        $this->assertEqualsWithDelta(1.0, array_sum(array_column($all, 'chance')), 0.0001);
        $weak = $this->user->type->weak_tags;
        $top = $all[0]['distraction'];
        $this->assertContains($top->tag, $weak);
        $this->assertCount(3, $this->getJson('/state')->json('forecast'));
    }
}
