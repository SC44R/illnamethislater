<?php

namespace Tests\Feature;

use App\Models\Cause;
use App\Models\Distraction;
use App\Models\GearItem;
use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;
use App\Models\UserGear;
use App\Services\DistractionScheduler;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sprint 3 from the server side: Bestiary, exploring, gear and tools, the workshop and the shop. */
class Sprint3Test extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::create(['name' => 'Tester', 'email' => 'tester@example.com', 'password' => 'secret123']);
        $this->user->forceFill(['game_date' => '2026-01-10'])->save();
        $this->user->refresh();
        $this->actingAs($this->user)->postJson('/character', ['type_id' => 1])->assertOk();    // Avoider: Drive 2, Calm 5, Willpower 5
        $this->user->refresh();
    }

    /* ---------------------------------------------------------------- helpers */

    private function makeTask(array $o = []): Task
    {
        return Task::create($o + ['user_id' => $this->user->id, 'title' => 'Study', 'type' => 'practice', 'size' => 'large', 'difficulty' => 1,
            'due_date' => '2026-01-14', 'cause_id' => Cause::first()->id, 'status' => 'open', 'minigame' => 'beat_click']);
    }

    private function makeSession(Task $task, int $seed, string $state = 'prep'): TaskSession
    {
        return TaskSession::create(['user_id' => $this->user->id, 'task_id' => $task->id, 'minigame' => $task->minigame, 'seed' => $seed,
            'game_date' => '2026-01-10', 'block_index' => 1, 'state' => $state, 'band' => $state === 'prep' ? null : 'normal']);
    }

    /** Rolls new sessions until one plays. Returns [session, rollJson]. */
    private function playable(): array
    {
        for ($seed = 1; $seed <= 80; $seed++) {
            $session = $this->makeSession($this->makeTask(), $seed);
            $r = $this->postJson("/sessions/{$session->id}/roll")->assertOk()->json();
            if ($r['outcome']['type'] === 'play') {
                return [$session->refresh(), $r];
            }
            $this->user->refresh()->forceFill(['last_flow_date' => null, 'slip_streak' => 0])->save();
        }
        $this->fail('no playable roll');
    }

    private function gear(string $code, int $copies = 1, bool $equipped = false): UserGear
    {
        return UserGear::updateOrCreate(['user_id' => $this->user->id, 'gear_id' => GearItem::where('code', $code)->value('id')], ['copies' => $copies, 'equipped' => $equipped]);
    }

    private function stats(): array
    {
        return app(StatsService::class)->compute($this->user->refresh());
    }

    /* ---------------------------------------------------------------- F11 Bestiary */

    public function test_all_twelve_distractions_are_in_the_bestiary_and_start_unknown(): void
    {
        $b = $this->getJson('/state')->json('bestiary');
        $this->assertCount(12, $b);
        $this->assertSame(['unknown'], array_values(array_unique(array_column($b, 'status'))));
        $this->assertNull($b[0]['name']);
        $this->assertNull($b[0]['tip']);
    }

    public function test_beating_a_distraction_unlocks_its_entry_once_and_failing_only_marks_it_seen(): void
    {
        [$session] = $this->playable();
        $events = TaskSession::find($session->id)->events()->get();
        $xp = $this->user->refresh()->xp;

        $first = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[0]->id, 'success' => true, 'elapsed_ms' => 300])->assertOk()->json();
        $this->assertTrue($first['bestiary']['first_beat']);
        $this->assertNotEmpty($first['bestiary']['tip']);
        $this->assertSame($xp + 5, $this->user->refresh()->xp);                  // a little XP, once

        $entry = collect($this->getJson('/state')->json('bestiary'))->firstWhere('status', 'beaten');
        $this->assertNotNull($entry['name']);
        $this->assertNotNull($entry['tip']);

        // the same kind of distraction again gives no second bonus
        $sameKind = $events->slice(1)->first(fn ($e) => $e->distraction_id === $events[0]->distraction_id);
        if ($sameKind) {
            $again = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $sameKind->id, 'success' => true, 'elapsed_ms' => 300])->json();
            $this->assertFalse($again['bestiary']['first_beat']);
        }

        // a different one that we fail is only "seen": no name, no tip
        $other = $events->first(fn ($e) => $e->distraction_id !== $events[0]->distraction_id);
        $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $other->id, 'success' => false, 'elapsed_ms' => 100])->assertOk();
        $seen = collect($this->getJson('/state')->json('bestiary'))->firstWhere('id', $other->distraction_id);
        $this->assertSame('seen', $seen['status']);
        $this->assertNull($seen['name']);
        $this->assertNull($seen['tip']);
        $this->assertSame(1, $seen['encounters']);
    }

    /* ---------------------------------------------------------------- F13 exploring */

    public function test_exploring_uses_a_free_block_and_gives_one_or_two_items(): void
    {
        $r = $this->postJson('/explore', ['area' => 'library'])->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, count($r['items']));
        $this->assertLessThanOrEqual(2, count($r['items']));
        $this->assertSame(1, $r['free_blocks_left']);                           // the default day has two free blocks
        $this->postJson('/explore', ['area' => 'library'])->assertOk();
        $this->postJson('/explore', ['area' => 'library'])->assertStatus(422)->assertJson(['error' => 'no_free_block']);
        $this->assertSame(2, \App\Models\FreeTimeAction::where('user_id', $this->user->id)->count());
    }

    public function test_areas_unlock_with_the_level(): void
    {
        $this->postJson('/explore', ['area' => 'cafe'])->assertStatus(422)->assertJson(['error' => 'area_locked']);
        $this->postJson('/explore', ['area' => 'park'])->assertStatus(422)->assertJson(['error' => 'area_locked']);
        $this->postJson('/explore', ['area' => 'beach'])->assertStatus(422);
        $this->user->forceFill(['level' => 3])->save();
        $this->postJson('/explore', ['area' => 'cafe'])->assertOk();
        $areas = collect($this->getJson('/state')->json('areas'))->keyBy('code');
        $this->assertTrue($areas['cafe']['unlocked']);
        $this->assertFalse($areas['park']['unlocked']);
    }

    public function test_the_pity_rule_gives_a_rare_after_twelve_explorations_without_one(): void
    {
        $this->user->forceFill(['pity_counter' => 12])->save();
        $r = $this->postJson('/explore', ['area' => 'library'])->assertOk()->json();
        $this->assertSame('rare', $r['items'][0]['rarity']);
        $this->assertSame(0, $r['pity']);
        $this->assertSame(0, (int) $this->user->refresh()->pity_counter);
    }

    public function test_the_pity_counter_goes_up_when_there_is_no_rare(): void
    {
        $this->user->forceFill(['pity_counter' => 3])->save();
        $r = $this->postJson('/explore', ['area' => 'library'])->assertOk()->json();
        $gotRare = in_array('rare', array_column($r['items'], 'rarity'), true);
        $this->assertSame($gotRare ? 0 : 4, $r['pity']);
    }

    public function test_finding_something_twice_keeps_a_duplicate(): void
    {
        $inv = app(\App\Services\InventoryService::class);
        $id = GearItem::where('code', 'eraser')->value('id');
        $this->assertFalse($inv->grant($this->user, 'gear', $id)['duplicate']);
        $this->assertTrue($inv->grant($this->user, 'gear', $id)['duplicate']);
        $this->assertSame(2, (int) UserGear::where('user_id', $this->user->id)->where('gear_id', $id)->value('copies'));
        $cardId = \App\Models\Card::where('code', 'chunker')->value('id');       // not a starter card
        $this->assertFalse($inv->grant($this->user, 'card', $cardId)['duplicate']);
        $this->assertTrue($inv->grant($this->user, 'card', $cardId)['duplicate']);   // the second copy becomes a shard
        $this->assertSame(1, (int) \App\Models\UserCard::where('user_id', $this->user->id)->where('card_id', $cardId)->value('shards'));
    }

    /* ---------------------------------------------------------------- F12 gear */

    public function test_equipping_gear_raises_the_stats_and_a_second_piece_in_the_slot_replaces_the_first(): void
    {
        $before = $this->stats();
        $tempo = $this->gear('tempo_headphones');
        $quiet = $this->gear('quiet_headphones');
        $this->postJson('/gear/equip', ['id' => $tempo->id])->assertOk();
        $this->assertSame($before['drive'] + 2, $this->stats()['drive']);

        $this->postJson('/gear/equip', ['id' => $quiet->id])->assertOk();         // same slot: replaces
        $this->assertFalse((bool) $tempo->refresh()->equipped);
        $this->assertSame($before['drive'], $this->stats()['drive']);
        $this->assertSame($before['calm'] + 2, $this->stats()['calm']);
        $this->assertSame(1, $this->stats()['space_damage_reduction']);

        $this->postJson('/gear/unequip', ['id' => $quiet->id])->assertOk();
        $this->assertSame($before['calm'], $this->stats()['calm']);
    }

    public function test_the_bag_and_watch_slots_unlock_at_levels_3_and_5(): void
    {
        $bag = $this->gear('canvas_satchel');
        $watch = $this->gear('silent_watch');
        $this->postJson('/gear/equip', ['id' => $bag->id])->assertStatus(422)->assertJson(['error' => 'slot_locked']);
        $this->user->forceFill(['level' => 3])->save();
        $this->postJson('/gear/equip', ['id' => $bag->id])->assertOk();
        $this->postJson('/gear/equip', ['id' => $watch->id])->assertStatus(422)->assertJson(['error' => 'slot_locked']);
        $this->user->forceFill(['level' => 5])->save();
        $this->postJson('/gear/equip', ['id' => $watch->id])->assertOk();
        $this->assertContains('watch', $this->getJson('/state')->json('gear.slots'));
    }

    public function test_you_cannot_equip_someone_elses_gear(): void
    {
        $other = User::create(['name' => 'Other', 'email' => 'o@example.com', 'password' => 'secret123']);
        $theirs = UserGear::create(['user_id' => $other->id, 'gear_id' => GearItem::first()->id]);
        $this->postJson('/gear/equip', ['id' => $theirs->id])->assertStatus(422)->assertJson(['error' => 'gear_not_owned']);
    }

    public function test_the_library_set_gives_calm_at_two_pieces_and_forgives_a_slip_at_four(): void
    {
        $this->user->forceFill(['level' => 5])->save();
        $base = $this->stats()['calm'];
        foreach (['reading_lamp', 'quiet_headphones'] as $code) {
            $this->postJson('/gear/equip', ['id' => $this->gear($code)->id])->assertOk();
        }
        // lamp +1 Calm, headphones +2 Calm, and 2 set pieces +2 Calm
        $this->assertSame($base + 1 + 2 + 2, $this->stats()['calm']);
        $this->assertFalse($this->stats()['forgive']);
        foreach (['canvas_satchel', 'silent_watch'] as $code) {
            $this->postJson('/gear/equip', ['id' => $this->gear($code)->id])->assertOk();
        }
        $this->assertTrue($this->stats()['forgive']);

        [$session] = $this->playable();
        $events = TaskSession::find($session->id)->events()->get();
        $focus = TaskSession::find($session->id)->focus_current;
        $r = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[0]->id, 'success' => false, 'elapsed_ms' => 100])->assertOk()->json();
        $this->assertSame('forgiven', $r['result']);                              // the first slip costs nothing
        $this->assertSame($focus, $r['session']['focus_current']);
        $r2 = $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[1]->id, 'success' => false, 'elapsed_ms' => 100])->assertOk()->json();
        $this->assertSame('failed', $r2['result']);                               // only the first one is forgiven
        $this->assertLessThan($focus, $r2['session']['focus_current']);
    }

    public function test_gear_luck_goes_into_the_fate_roll(): void
    {
        $this->postJson('/gear/equip', ['id' => $this->gear('eraser')->id])->assertOk();      // +1 roll
        $s = $this->makeSession($this->makeTask(), 61);
        $r = $this->postJson("/sessions/{$s->id}/roll")->assertOk()->json();
        $this->assertSame(1, collect($r['roll']['modifiers'])->firstWhere('code', 'gear')['value']);
    }

    public function test_a_longer_window_and_less_noise_damage_come_from_gear(): void
    {
        $this->user->forceFill(['level' => 5])->save();
        $task = $this->makeTask();
        $scheduler = app(DistractionScheduler::class);

        $plain = $this->makeSession($task, 71, 'playing');
        $without = $scheduler->build($plain, $this->stats());

        $this->postJson('/gear/equip', ['id' => $this->gear('silent_watch')->id])->assertOk();         // +1000 ms to dismiss
        $this->postJson('/gear/equip', ['id' => $this->gear('quiet_headphones')->id])->assertOk();      // SPACE hurts 1 less
        $geared = $this->makeSession($task, 71, 'playing');                                              // same seed, same distractions
        $with = $scheduler->build($geared, $this->stats());

        $this->assertSame(array_column($without, 'tag'), array_column($with, 'tag'));
        $calmGain = $this->stats()['calm'] - 5;                                  // the headphones also add Calm, and Calm lengthens the window by 200 ms each
        foreach ($without as $i => $e) {
            $this->assertSame($e['window_ms'] + 1000 + 200 * $calmGain, $with[$i]['window_ms']);
            if ($e['tag'] === 'SPACE') {
                $this->assertSame(max(1, $e['damage'] - 1), $with[$i]['damage']);
            }
        }
    }

    /* ---------------------------------------------------------------- the Eraser tool */

    public function test_the_eraser_gives_back_the_last_focus_loss_once(): void
    {
        $this->postJson('/gear/equip', ['id' => $this->gear('eraser')->id])->assertOk();
        [$session, $r] = $this->playable();
        $this->assertSame(1, $r['outcome']['config']['tools']['eraser']);
        $this->assertFalse($r['outcome']['config']['tools']['planner']);

        $this->postJson("/sessions/{$session->id}/tool", ['tool' => 'eraser'])->assertStatus(422)->assertJson(['error' => 'nothing_to_undo']);

        $events = TaskSession::find($session->id)->events()->get();
        $full = TaskSession::find($session->id)->focus_current;
        $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[0]->id, 'success' => false, 'elapsed_ms' => 100])->assertOk();
        $this->assertLessThan($full, TaskSession::find($session->id)->focus_current);

        $used = $this->postJson("/sessions/{$session->id}/tool", ['tool' => 'eraser'])->assertOk()->json();
        $this->assertGreaterThan(0, $used['restored']);
        $this->assertSame($full, $used['session']['focus_current']);
        $this->assertSame(0, $used['charges']['eraser']);

        $this->postJson("/sessions/{$session->id}/dismiss", ['event_id' => $events[1]->id, 'success' => false, 'elapsed_ms' => 100])->assertOk();
        $this->postJson("/sessions/{$session->id}/tool", ['tool' => 'eraser'])->assertStatus(422)->assertJson(['error' => 'no_tool_charges']);   // once per task
    }

    public function test_without_the_eraser_there_is_no_tool_and_the_planner_shows_the_next_distraction(): void
    {
        [$session, $r] = $this->playable();
        $this->assertSame(0, $r['outcome']['config']['tools']['eraser']);
        $this->postJson("/sessions/{$session->id}/tool", ['tool' => 'eraser'])->assertStatus(422)->assertJson(['error' => 'no_tool_charges']);

        $this->user->forceFill(['level' => 3])->save();                        // the bag slot opens at level 3
        $this->postJson('/gear/equip', ['id' => $this->gear('planner')->id])->assertOk();
        [, $r2] = $this->playable();
        $this->assertTrue($r2['outcome']['config']['tools']['planner']);
    }

    /* ---------------------------------------------------------------- F14 workshop */

    public function test_upgrading_needs_three_copies_uses_two_and_stops_at_plus_three(): void
    {
        $g = $this->gear('eraser', 2);
        $this->postJson('/workshop/upgrade', ['id' => $g->id])->assertStatus(422)->assertJson(['error' => 'not_enough_copies']);
        $g->update(['copies' => 3]);
        $this->postJson('/workshop/upgrade', ['id' => $g->id])->assertOk()->assertJson(['upgrade_level' => 1, 'copies' => 1]);
        $g->update(['copies' => 3, 'upgrade_level' => 3]);
        $this->postJson('/workshop/upgrade', ['id' => $g->id])->assertStatus(422)->assertJson(['error' => 'max_upgrade']);

        $this->postJson('/gear/equip', ['id' => $g->id])->assertOk();                  // Eraser: main stat is Willpower
        $this->assertSame(5 + 2 + 3, $this->stats()['willpower']);                    // base 5 + gear 2 + upgrade level 3
    }

    public function test_fusing_spare_gear_gives_a_higher_rarity_and_costs_coins(): void
    {
        $this->gear('sticky_note_pad', 4);                                            // common, 3 spare copies
        $this->postJson('/workshop/fuse', ['rarity' => 'common'])->assertStatus(422)->assertJson(['error' => 'not_enough_coins']);
        $this->user->forceFill(['coins' => 50])->save();
        $r = $this->postJson('/workshop/fuse', ['rarity' => 'common'])->assertOk()->json();
        $this->assertSame('uncommon', $r['item']['rarity']);
        $this->assertSame(30, $r['coins']);                                           // cost 20
        $this->assertSame(1, (int) UserGear::where('user_id', $this->user->id)->whereHas('gear', fn ($q) => $q->where('code', 'sticky_note_pad'))->value('copies'));
        $this->postJson('/workshop/fuse', ['rarity' => 'common'])->assertStatus(422)->assertJson(['error' => 'not_enough_extras']);
        $this->postJson('/workshop/fuse', ['rarity' => 'rare'])->assertStatus(422);
    }

    public function test_a_failed_fuse_changes_nothing(): void
    {
        $g = $this->gear('sticky_note_pad', 2);
        $this->user->forceFill(['coins' => 100])->save();
        $this->postJson('/workshop/fuse', ['rarity' => 'common'])->assertStatus(422);
        $this->assertSame(2, (int) $g->refresh()->copies);
        $this->assertSame(100, (int) $this->user->refresh()->coins);
    }

    public function test_five_shards_become_a_skill_point(): void
    {
        $cardId = \App\Models\UserCard::where('user_id', $this->user->id)->value('card_id');
        $this->postJson('/workshop/shards', ['card_id' => $cardId])->assertStatus(422)->assertJson(['error' => 'not_enough_shards']);
        \App\Models\UserCard::where('user_id', $this->user->id)->where('card_id', $cardId)->update(['shards' => 6]);
        $this->postJson('/workshop/shards', ['card_id' => $cardId])->assertOk()->assertJson(['skill_points' => 1, 'shards' => 1]);
    }

    /* ---------------------------------------------------------------- F15 shop */

    public function test_the_shop_has_six_items_and_they_are_the_same_all_day(): void
    {
        $a = $this->getJson('/state')->json('shop');
        $b = $this->getJson('/state')->json('shop');
        $this->assertCount(6, $a);
        $this->assertSame($a, $b);
        foreach ($a as $item) {
            $this->assertSame(['common' => 30, 'uncommon' => 80, 'rare' => 200][$item['rarity']], $item['price']);
        }
        $other = User::create(['name' => 'Other', 'email' => 'o@example.com', 'password' => 'secret123']);
        $other->forceFill(['game_date' => '2026-01-10'])->save();
        $this->assertSame(array_column($a, 'name'), array_column($this->actingAs($other)->getJson('/state')->json('shop'), 'name'));   // the same for everyone on the same day
    }

    public function test_the_shop_stock_changes_the_next_day(): void
    {
        $today = array_column($this->getJson('/state')->json('shop'), 'name');
        $this->postJson('/planner/end-day')->assertOk();
        $tomorrow = array_column($this->getJson('/state')->json('shop'), 'name');
        $this->assertCount(6, $tomorrow);
        $this->assertNotSame($today, $tomorrow);
    }

    public function test_buying_costs_coins_gives_the_item_and_works_once(): void
    {
        $item = $this->getJson('/state')->json('shop.0');
        $this->postJson('/shop/buy', ['id' => $item['id']])->assertStatus(422)->assertJson(['error' => 'not_enough_coins']);
        $this->user->forceFill(['coins' => $item['price'] + 5])->save();
        $r = $this->postJson('/shop/buy', ['id' => $item['id']])->assertOk()->json();
        $this->assertSame(5, $r['coins']);
        $this->assertSame($item['name'], $r['item']['name']);
        $this->assertTrue($this->getJson('/state')->json('shop.0.bought'));
        $this->user->forceFill(['coins' => 999])->save();
        $this->postJson('/shop/buy', ['id' => $item['id']])->assertStatus(422)->assertJson(['error' => 'already_bought']);
        $this->postJson('/shop/buy', ['id' => 999999])->assertStatus(422)->assertJson(['error' => 'not_in_stock']);
        $this->assertSame(999, (int) $this->user->refresh()->coins);
    }
}
