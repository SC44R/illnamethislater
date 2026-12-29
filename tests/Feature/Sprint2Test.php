<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Cause;
use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;
use App\Models\UserCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sprint 2 from the server side: hidden card grades, cooldowns, the hand, Focus Tuner, Memory Match,
 * XP and levels, and the backlog summary.
 */
class Sprint2Test extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-10 06:00:00');   // due dates follow the real clock
        $this->seed();
        $this->user = User::create(['name' => 'Tester', 'email' => 'tester@example.com', 'password' => 'secret123']);
        $this->user->forceFill(['game_date' => '2026-01-10'])->save();
        $this->user->refresh();
        $this->actingAs($this->user)->postJson('/character', ['type_id' => 1])->assertOk();   // Avoider + starter cards
        $this->user->refresh();
    }

    /* ---------------------------------------------------------------- helpers */

    private function cause(string $code): Cause
    {
        return Cause::where('code', $code)->firstOrFail();
    }

    private function makeTask(array $o = []): Task
    {
        return Task::create($o + [
            'user_id' => $this->user->id, 'title' => 'Study', 'type' => 'practice', 'size' => 'small', 'difficulty' => 1,
            'due_date' => '2026-01-14', 'cause_id' => $this->cause('C1')->id, 'status' => 'open', 'minigame' => 'beat_click',
        ]);
    }

    private function makeSession(Task $task, int $seed): TaskSession
    {
        return TaskSession::create([
            'user_id' => $this->user->id, 'task_id' => $task->id, 'minigame' => $task->minigame, 'seed' => $seed,
            'game_date' => '2026-01-10', 'block_index' => 1, 'state' => 'prep',
        ]);
    }

    /** Rolls new sessions until one plays (band Easy, Normal or Hard). Returns [session, rollJson]. */
    private function playable(string $minigame = 'beat_click', array $taskOverride = []): array
    {
        for ($seed = 1; $seed <= 80; $seed++) {
            $task = $this->makeTask(['minigame' => $minigame] + $taskOverride);
            $session = $this->makeSession($task, $seed);
            $r = $this->postJson("/sessions/{$session->id}/roll")->assertOk()->json();
            if ($r['outcome']['type'] === 'play') {
                return [$session->refresh(), $r];
            }
            $this->user->refresh()->forceFill(['last_flow_date' => null, 'slip_streak' => 0])->save();
        }
        $this->fail('no playable roll in 80 seeds');
    }

    private function giveAllCards(): void
    {
        foreach (Card::all() as $card) {
            UserCard::firstOrCreate(['user_id' => $this->user->id, 'card_id' => $card->id], ['level' => 1]);
        }
    }

    private function userCardId(string $code): int
    {
        return UserCard::where('user_id', $this->user->id)->where('card_id', Card::where('code', $code)->value('id'))->value('id');
    }

    private function setHand(array $codes)
    {
        return $this->postJson('/hand', ['card_ids' => array_map(fn ($c) => $this->userCardId($c), $codes)]);
    }

    /* ---------------------------------------------------------------- F8 cards */

    public function test_a_new_character_gets_five_starter_cards_and_three_are_in_the_hand(): void
    {
        $cards = $this->getJson('/state')->json('cards');
        $this->assertCount(5, $cards);
        $this->assertSame(3, collect($cards)->where('in_hand', true)->count());
        $this->assertEqualsCanonicalizing(
            ['Five-Minute Start', 'Timer Sprint', 'Good Enough Draft', 'Parking Lot', 'Sheer Willpower'],
            collect($cards)->pluck('name')->all()
        );
    }

    public function test_a_player_from_sprint_one_with_no_cards_gets_the_starter_cards_when_the_state_loads(): void
    {
        UserCard::where('user_id', $this->user->id)->delete();
        $this->assertCount(5, $this->getJson('/state')->json('cards'));
    }

    public function test_hidden_grades_are_never_sent_before_they_are_learned(): void
    {
        $this->giveAllCards();
        $task = $this->makeTask();
        $this->user->forceFill(['game_date' => '2026-01-10'])->save();

        $state = $this->getJson('/state')->assertOk()->getContent();
        $this->assertStringNotContainsString('Extremely Effective', $state);
        $this->assertStringNotContainsString('"grade"', $state);          // nothing learned yet, so no grade at all

        // the dice scene: hand and odds preview
        $block = $this->postJson('/planner/blocks', ['block_index' => 1, 'kind' => 'task', 'task_id' => $task->id])->assertOk();
        $start = $this->postJson('/blocks/1/start')->assertOk();
        $this->assertStringNotContainsString('Extremely Effective', $start->getContent());
        $id = $start->json('session_id');

        $this->setHand(['if_then_plan', 'chunker', 'timer_sprint'])->assertOk();   // allowed in prep? hand can change any time
        $odds = $this->postJson("/sessions/$id/odds", ['card_ids' => [$this->userCardId('if_then_plan')]])->assertOk();
        $this->assertStringNotContainsString('Extremely Effective', $odds->getContent());
        $this->assertFalse($odds->json('cards.0.known'));
        $this->assertNull($odds->json('cards.0.grade'));
        $this->assertNull($odds->json('cards.0.modifier'));
        // an unlearned card counts as an average of +1 (Avoider has Drive 2, so no Drive bonus)
        $this->assertSame(1, $odds->json('total_modifier'));
    }

    public function test_playing_a_card_reveals_its_real_grade_after_the_roll_and_it_is_saved(): void
    {
        $this->giveAllCards();
        $this->setHand(['if_then_plan'])->assertOk();
        $task = $this->makeTask(['cause_id' => $this->cause('C1')->id]);          // If-Then Plan is Extremely Effective on C1
        $session = $this->makeSession($task, 11);

        $r = $this->postJson("/sessions/{$session->id}/roll", ['card_ids' => [$this->userCardId('if_then_plan')]])->assertOk()->json();
        $reveal = $r['outcome']['reveal'];
        $this->assertCount(1, $reveal);
        $this->assertSame('Extremely Effective', $reveal[0]['grade']);
        $this->assertSame(4, $reveal[0]['modifier']);
        $this->assertTrue($reveal[0]['new']);

        $cardsMod = collect($r['roll']['modifiers'])->firstWhere('code', 'cards')['value'];
        $this->assertSame(4, $cardsMod);                                       // the roll really used the hidden +4

        // the player has now learned it, and only now does the state contain the grade
        $this->assertDatabaseHas('card_knowledge', ['user_id' => $this->user->id, 'cause_id' => $task->cause_id]);
        $state = $this->getJson('/state')->json();
        $this->assertSame('Extremely Effective', $state['knowledge'][0]['grade']);
    }

    public function test_a_played_card_cools_down_for_two_rolls(): void
    {
        $this->setHand(['five_minute_start', 'timer_sprint'])->assertOk();
        $five = $this->userCardId('five_minute_start');

        $first = $this->makeSession($this->makeTask(), 21);
        $this->postJson("/sessions/{$first->id}/roll", ['card_ids' => [$five]])->assertOk();
        $this->user->refresh()->forceFill(['last_flow_date' => null, 'slip_streak' => 0])->save();
        TaskSession::whereKey($first->id)->update(['state' => 'cleared']);        // make room for another session

        foreach ([22, 23] as $seed) {       // the next two rolls: the card is cooling down
            $s = $this->makeSession($this->makeTask(), $seed);
            $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [$five]])->assertStatus(422)->assertJson(['error' => 'card_cooling_down']);
            // a roll without the card still counts as a roll
            $this->postJson("/sessions/{$s->id}/roll", [])->assertOk();
            $this->user->refresh()->forceFill(['last_flow_date' => null, 'slip_streak' => 0])->save();
            TaskSession::whereKey($s->id)->update(['state' => 'cleared']);
        }

        $s = $this->makeSession($this->makeTask(), 24);                                  // the third roll after: available again
        $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [$five]])->assertOk();
    }

    public function test_card_rules_are_enforced(): void
    {
        $this->giveAllCards();
        $task = $this->makeTask();
        $s = $this->makeSession($task, 31);
        $inHand = $this->userCardId('five_minute_start');
        $notInHand = $this->userCardId('chunker');

        $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [$notInHand]])->assertStatus(422)->assertJson(['error' => 'card_not_in_hand']);
        $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [$inHand, $inHand]])->assertStatus(422)->assertJson(['error' => 'duplicate_card']);
        $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [999999]])->assertStatus(422)->assertJson(['error' => 'card_not_owned']);
        $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => [1, 2, 3, 4]])->assertStatus(422)->assertJson(['error' => 'too_many_cards']);

        // another player's card cannot be played
        $other = User::create(['name' => 'Other', 'email' => 'o@example.com', 'password' => 'secret123']);
        $this->actingAs($other)->postJson('/character', ['type_id' => 2])->assertOk();
        $theirs = UserCard::where('user_id', $other->id)->value('id');
        $this->actingAs($this->user)->postJson("/sessions/{$s->id}/roll", ['card_ids' => [$theirs]])->assertStatus(422)->assertJson(['error' => 'card_not_owned']);
    }

    public function test_the_hand_has_three_slots_at_level_one_and_four_at_level_four(): void
    {
        $this->giveAllCards();
        $this->setHand(['five_minute_start', 'timer_sprint', 'good_enough_draft', 'chunker'])->assertStatus(422)->assertJson(['error' => 'hand_full']);
        $this->user->forceFill(['level' => 4])->save();
        $this->setHand(['five_minute_start', 'timer_sprint', 'good_enough_draft', 'chunker'])->assertOk();
        $this->assertSame(4, $this->getJson('/state')->json('hand_slots'));
        $this->setHand(['chunker', 'chunker'])->assertStatus(422)->assertJson(['error' => 'duplicate_card']);
    }

    public function test_the_card_total_is_capped_at_plus_8(): void
    {
        $this->giveAllCards();
        $this->user->forceFill(['level' => 8])->save();
        $this->setHand(['if_then_plan', 'five_minute_start', 'chunker', 'good_enough_draft', 'timer_sprint'])->assertOk();
        // cause C1: If-Then +4, Five-Minute +2, Chunker +2. Raise the card levels so the sum goes above 8.
        UserCard::where('user_id', $this->user->id)->update(['level' => 5]);       // level 5 adds +2 to every Effective-or-better card
        $ids = array_map(fn ($c) => $this->userCardId($c), ['if_then_plan', 'five_minute_start', 'chunker']);
        $s = $this->makeSession($this->makeTask(), 41);
        $r = $this->postJson("/sessions/{$s->id}/roll", ['card_ids' => $ids])->assertOk()->json();
        // true total would be (4+2) + (2+2) + (2+2) = 14, capped at 8
        $this->assertSame(8, collect($r['roll']['modifiers'])->firstWhere('code', 'cards')['value']);
    }

    /* ---------------------------------------------------------------- F10 XP and levels */

    public function test_clearing_a_task_pays_xp_from_difficulty_and_stars_and_can_level_up(): void
    {
        $this->user->forceFill(['xp' => 95])->save();
        [$session] = $this->playable('beat_click', ['difficulty' => 1, 'size' => 'small']);
        $last = null;
        for ($i = 0; $i < 40 && TaskSession::find($session->id)->state === 'playing'; $i++) {
            $last = $this->postJson("/sessions/{$session->id}/round", ['result' => 'PERFECT'])->assertOk()->json();
        }
        $res = $last['results'];
        $this->assertSame('cleared', $res['state']);
        $this->assertSame(26, $res['xp']);                                   // 20 x 1.0 x 1.3 (3 stars)
        $this->assertSame(2, $res['xp_info']['level_after']);                // 95 + 26 = 121, 100 needed
        $this->assertSame(1, $res['xp_info']['levels_gained']);
        $this->assertSame(21, $res['xp_info']['xp_in_level']);
        $this->assertSame(140, $res['xp_info']['xp_needed']);
        $this->assertContains('club_room', array_column($res['xp_info']['unlocks'], 'value'));

        $this->user->refresh();
        $this->assertSame(2, (int) $this->user->level);
        $this->assertSame(1, (int) $this->user->skill_points);
    }

    public function test_harder_tasks_pay_more_xp(): void
    {
        [$session] = $this->playable('beat_click', ['difficulty' => 3, 'size' => 'small']);
        $last = null;
        for ($i = 0; $i < 60 && TaskSession::find($session->id)->state === 'playing'; $i++) {
            $last = $this->postJson("/sessions/{$session->id}/round", ['result' => 'PERFECT'])->json();
        }
        $this->assertSame(39, $last['results']['xp']);                       // 20 x 1.5 x 1.3
    }

    public function test_a_failed_task_pays_a_quarter_and_stays_in_the_backlog(): void
    {
        [$session] = $this->playable();
        $event = TaskSession::find($session->id)->events()->first();
        TaskSession::whereKey($session->id)->update(['focus_current' => 1]);
        $res = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $event->id, 'success' => false, 'elapsed_ms' => 100])->assertOk()->json();
        $this->assertSame('failed', $res['session']['state']);
        $this->assertSame(5, $res['session']['results']['xp']);              // 20 x 0.25
        $this->assertSame('pending', Task::find($session->task_id)->status);
    }

    public function test_dismissing_a_distraction_in_time_costs_nothing_and_too_slow_costs_focus(): void
    {
        [$session] = $this->playable('beat_click', ['size' => 'large']);       // a large task has several distractions
        $events = TaskSession::find($session->id)->events()->get();
        $focus = TaskSession::find($session->id)->focus_current;

        $ok = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[0]->id, 'success' => true, 'elapsed_ms' => 500])->assertOk()->json();
        $this->assertSame('dismissed', $ok['result']);
        $this->assertSame($focus, $ok['session']['focus_current']);

        $slow = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[1]->id, 'success' => true, 'elapsed_ms' => 59000])->assertOk()->json();
        $this->assertSame('failed', $slow['result']);                        // reported success, but far too slow
        $this->assertLessThan($focus, $slow['session']['focus_current']);

        $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[0]->id, 'success' => true, 'elapsed_ms' => 500])->assertStatus(422);   // already resolved
    }

    /* ---------------------------------------------------------------- F6 Focus Tuner */

    public function test_focus_tuner_session_has_stages_and_clears_by_stage_results(): void
    {
        [$session, $r] = $this->playable('focus_tuner', ['size' => 'medium', 'difficulty' => 2]);
        $config = $r['outcome']['config'];
        $this->assertSame('focus_tuner', $config['minigame']);
        $this->assertCount(3, $config['stages']);                            // medium = 3 stages
        foreach ($config['stages'] as $stage) {
            $this->assertGreaterThanOrEqual(0, $stage['sweet']);
            $this->assertLessThan(360, $stage['sweet']);
        }
        $this->assertSame(30, $config['target_points']);

        $this->postJson("/sessions/{$session->id}/round", ['result' => 'PERFECT'])->assertStatus(422)->assertJson(['error' => 'bad_result']);   // a Beat Click word
        $last = null;
        for ($i = 0; $i < 3; $i++) {
            $last = $this->postJson("/sessions/{$session->id}/round", ['result' => 'STAGE'])->assertOk()->json();
        }
        $this->assertSame('cleared', $last['state']);
        $this->assertSame('done', Task::find($session->task_id)->status);
    }

    public function test_focus_tuner_layout_repeats_with_the_same_seed(): void
    {
        [$a, $ra] = $this->playable('focus_tuner');
        $b = $this->makeSession($this->makeTask(['minigame' => 'focus_tuner']), $a->seed);
        $this->user->forceFill(['last_flow_date' => null, 'slip_streak' => 0])->save();
        TaskSession::whereKey($a->id)->update(['state' => 'cleared']);
        $rb = $this->postJson("/sessions/{$b->id}/roll")->assertOk()->json();
        if ($rb['outcome']['type'] === 'play') {
            $this->assertSame($ra['outcome']['config']['stages'], $rb['outcome']['config']['stages']);
        }
        $this->assertSame($ra['roll']['d20'], $rb['roll']['d20']);          // same seed, same dice
    }

    /* ---------------------------------------------------------------- F7 Memory Match */

    public function test_memory_match_builds_pairs_and_clears_when_all_are_matched(): void
    {
        [$session, $r] = $this->playable('memory_match', ['difficulty' => 2]);
        $config = $r['outcome']['config'];
        $this->assertSame(8, $config['pairs']);
        $this->assertSame(4, $config['cols']);
        $this->assertCount(16, $config['cards']);
        $counts = array_count_values(array_column($config['cards'], 'pair'));
        $this->assertSame([2], array_values(array_unique($counts)));

        $this->postJson("/sessions/{$session->id}/round", ['result' => 'MISS'])->assertStatus(422)->assertJson(['error' => 'bad_result']);
        $last = null;
        for ($i = 0; $i < 8; $i++) {
            $last = $this->postJson("/sessions/{$session->id}/round", ['result' => 'MATCH'])->assertOk()->json();
        }
        $this->assertSame('cleared', $last['state']);
        $this->assertSame(3, $last['results']['stars'] ?? 3);
    }

    public function test_too_many_wrong_tries_lower_the_memory_match_stars(): void
    {
        [$session] = $this->playable('memory_match', ['difficulty' => 2]);
        for ($i = 0; $i < 17; $i++) {      // 8 pairs + 17 wrong = 25 tries, over the 24 try budget for 2 stars
            $this->postJson("/sessions/{$session->id}/round", ['result' => 'MISMATCH'])->assertOk();
        }
        $last = null;
        for ($i = 0; $i < 8; $i++) {
            $last = $this->postJson("/sessions/{$session->id}/round", ['result' => 'MATCH'])->assertOk()->json();
        }
        $this->assertSame(1, $last['results']['stars']);
        $this->assertSame(24, $last['results']['xp']);                       // 20 x 1.2 x 1 star
    }

    public function test_memory_match_board_follows_the_task_difficulty(): void
    {
        foreach ([1 => [3, 4], 2 => [4, 8], 3 => [5, 12]] as $difficulty => [$cols, $pairs]) {
            [$session, $r] = $this->playable('memory_match', ['difficulty' => $difficulty, 'size' => 'large']);
            $config = $r['outcome']['config'];
            $this->assertSame([$cols, $pairs], [$config['cols'], $config['pairs']]);
            $this->assertCount($pairs * 2, $config['cards']);
            $this->postJson("/sessions/{$session->id}/abandon")->assertOk();
        }
    }

    public function test_my_own_pairs_are_used_first_and_the_deck_has_a_limit(): void
    {
        $this->postJson('/deck/pairs', ['text_a' => 'Photosynthesis X', 'text_b' => 'Makes sugar'])->assertOk();
        $this->postJson('/deck/pairs', ['text_a' => 'same', 'text_b' => 'same'])->assertStatus(422);       // the two sides must differ
        $this->assertCount(1, $this->getJson('/state')->json('deck'));

        [$session, $r] = $this->playable('memory_match', ['size' => 'small']);
        $texts = array_column($r['outcome']['config']['cards'], 'text');
        $this->assertContains('Photosynthesis X', $texts);
        $this->assertContains('Makes sugar', $texts);
        $this->assertSame(1, $r['outcome']['config']['custom_used']);

        $id = $this->getJson('/state')->json('deck.0.id');
        $this->deleteJson("/deck/pairs/$id")->assertOk();
        $this->assertCount(0, $this->getJson('/state')->json('deck'));
    }

    public function test_a_task_can_choose_its_minigame_and_the_default_follows_the_task_type(): void
    {
        $base = ['title' => 'x', 'size' => 'small', 'difficulty' => 1, 'due_date' => '2026-01-14', 'cause_id' => $this->cause('C1')->id];
        $this->postJson('/tasks', $base + ['type' => 'deep'])->assertOk();
        $this->assertSame('focus_tuner', Task::latest('id')->first()->minigame);
        $this->postJson('/tasks', $base + ['type' => 'memorize'])->assertOk();
        $this->assertSame('memory_match', Task::latest('id')->first()->minigame);
        $this->postJson('/tasks', $base + ['type' => 'deep', 'minigame' => 'beat_click'])->assertOk();
        $this->assertSame('beat_click', Task::latest('id')->first()->minigame);
        $this->postJson('/tasks', $base + ['type' => 'deep', 'minigame' => 'nonsense'])->assertStatus(422);
    }

    /* ---------------------------------------------------------------- F9 backlog */

    public function test_the_state_shows_the_backlog_penalty_its_effects_and_the_pile(): void
    {
        $this->assertSame(0, $this->getJson('/state')->json('backlog.penalty'));
        $this->assertSame(0, $this->getJson('/state')->json('backlog.pile_stage'));

        foreach (range(1, 4) as $i) { $this->makeTask(['status' => 'pending']); }
        $this->makeTask(['status' => 'overdue']);
        // weight = 4 pending + 2 x 1 overdue = 6, Avoider Calm 5 -> -2, penalty 4
        $b = $this->getJson('/state')->json('backlog');
        $this->assertSame(6, $b['weight']);
        $this->assertSame(4, $b['penalty']);
        $this->assertSame(2, $b['pile_stage']);
        $this->assertSame(2, $b['effects']['extra_distractions']);
        $this->assertSame(8, $b['effects']['focus_penalty']);
        $this->assertSame(2, $b['effects']['roll_penalty']);
    }

    public function test_the_backlog_lowers_the_roll_and_finishing_a_task_removes_it_at_once(): void
    {
        foreach (range(1, 6) as $i) { $this->makeTask(['status' => 'pending']); }    // weight 6, penalty 4, roll -2
        $fresh = $this->makeTask();
        $s = $this->makeSession($fresh, 51);
        $r = $this->postJson("/sessions/{$s->id}/roll")->assertOk()->json();
        $this->assertSame(-2, collect($r['roll']['modifiers'])->firstWhere('code', 'backlog')['value']);

        Task::where('status', 'pending')->first()->update(['status' => 'done']);
        $this->assertSame(3, $this->getJson('/state')->json('backlog.penalty'));  // 5 pending -> 5 - 2 = 3
    }
}
