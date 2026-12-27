<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PracticeMath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F19: club practice. */
class Sprint4PracticeTest extends TestCase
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
        $this->user->refresh()->forceFill(['level' => 2])->save();
    }

    public function test_medal_thresholds_are_exact(): void
    {
        $t = ['bronze' => 60, 'silver' => 100, 'gold' => 150];
        $expect = [59 => null, 60 => 'bronze', 99 => 'bronze', 100 => 'silver', 149 => 'silver', 150 => 'gold'];
        foreach ($expect as $score => $medal) {
            $this->assertSame($medal, PracticeMath::medal($score, $t), "score $score");
        }
        $this->assertSame(26, PracticeMath::score('beat_click', ['PERFECT', 'GOOD', 'GOOD', 'MISS'], 10, 4) + 8);
        $this->assertSame(2, PracticeMath::score('memory_match', ['MATCH', 'MISMATCH', 'MATCH']));
    }

    public function test_every_club_starts_with_a_playable_config(): void
    {
        $this->user->forceFill(['game_date' => '2026-01-10']);
        foreach (['beat_click' => 'layout', 'focus_tuner' => 'stages'] as $game => $key) {
            $this->assertNotEmpty($this->postJson('/practice/start', ['minigame' => $game])->assertOk()->json("config.$key"));
        }
        $this->postJson('/planner/end-day')->assertOk();
        $this->assertCount(16, $this->postJson('/practice/start', ['minigame' => 'memory_match'])->assertOk()->json('config.cards'));
    }

    public function test_a_run_uses_a_free_block_gives_points_once_and_is_capped(): void
    {
        $run = $this->postJson('/practice/start', ['minigame' => 'focus_tuner'])->assertOk()->json();
        $this->assertSame(1, $this->getJson('/state')->json('explore.free_blocks'));
        $this->postJson("/practice/{$run['run_id']}/finish", ['results' => ['STAGE', 'STAGE', 'STAGE']])
            ->assertOk()->assertJson(['score' => 3, 'medal' => 'gold', 'skill_points' => 2]);
        $this->assertSame(2, (int) $this->user->refresh()->skill_points);
        $this->postJson("/practice/{$run['run_id']}/finish", ['results' => []])->assertStatus(422)->assertJson(['error' => 'practice_not_running']);

        $this->postJson('/practice/start', ['minigame' => 'beat_click'])->assertOk();
        // a third free block does not get round the daily cap
        $this->postJson('/planner/blocks', ['block_index' => 3, 'kind' => 'free'])->assertOk();
        $this->postJson('/practice/start', ['minigame' => 'beat_click'])->assertStatus(422)->assertJson(['error' => 'practice_cap']);
    }

    public function test_locked_before_level_two_and_late_results_are_refused(): void
    {
        $this->user->forceFill(['level' => 1])->save();
        $this->postJson('/practice/start', ['minigame' => 'beat_click'])->assertStatus(422)->assertJson(['error' => 'area_locked']);
        $this->user->forceFill(['level' => 2])->save();
        $run = $this->postJson('/practice/start', ['minigame' => 'beat_click'])->assertOk()->json();
        $this->travel(2)->minutes();
        $this->postJson("/practice/{$run['run_id']}/finish", ['results' => ['PERFECT']])->assertStatus(422)->assertJson(['error' => 'practice_expired']);
    }
}
