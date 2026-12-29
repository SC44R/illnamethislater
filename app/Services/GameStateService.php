<?php

namespace App\Services;

use App\Models\Cause;
use App\Models\MemoryPair;
use App\Models\ProcrastinatorType;
use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;

/** Builds the JSON the browser needs to draw the room. */
class GameStateService
{
    public function __construct(
        private StatsService $stats,
        private PlannerService $planner,
        private BacklogService $backlog,
        private CardService $cards,
        private ProgressionService $progression,
        private GearService $gear,
        private BestiaryService $bestiary,
        private LootService $loot,
        private ShopService $shop,
        private SkillTreeService $tree,
        private DenService $den,
        private NudgeService $buddies,
        private PracticeService $practice,
        private ForecastService $forecast
    ) {
    }

    public function forGuest(): array
    {
        return ['auth' => false];
    }

    public function forUser(User $user): array
    {
        $this->cards->ensureStarterCards($user);   // players made in Sprint 1 get their starter cards here
        $this->planner->markOverdue($user);   // a real day may have passed since the last visit
        $plan = $this->planner->today($user);
        $active = TaskSession::where('user_id', $user->id)->whereIn('state', ['prep', 'playing'])->latest('id')->first();
        $hasType = (bool) $user->procrastinator_type_id;
        $stats = $hasType ? $this->stats->compute($user) : null;

        return [
            'auth' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'level' => (int) $user->level,
                'xp' => (int) $user->xp,
                'coins' => (int) $user->coins,
                'skill_points' => (int) $user->skill_points,
                'type_id' => $user->procrastinator_type_id,
                'game_date' => $this->planner->gameDate($user)->toDateString(),
                'day' => $this->planner->dayNumber($user),
                'today' => $this->planner->realDate(),
            ],
            'progress' => $this->progression->info($user),
            'stats' => $stats,
            'backlog' => $hasType ? $this->backlog->summary($user, $stats['calm']) : null,
            'types' => ProcrastinatorType::orderBy('id')->get(['id', 'code', 'name', 'icon', 'base_focus', 'base_willpower', 'base_calm', 'base_drive', 'description']),
            'causes' => Cause::orderBy('id')->get(['id', 'code', 'name', 'icon', 'description']),
            'tasks' => Task::where('user_id', $user->id)->orderByDesc('id')->limit(60)->get()->map(fn ($t) => [
                'id' => $t->id, 'title' => $t->title, 'type' => $t->type, 'size' => $t->size,
                'difficulty' => (int) $t->difficulty, 'due_date' => $t->due_date->toDateString(),
                'cause_id' => $t->cause_id, 'status' => $t->status, 'minigame' => $t->minigame,
            ])->values(),
            'plan' => [
                'date' => $plan->game_date->toDateString(),
                'blocks' => $plan->blocks->map(fn ($b) => [
                    'index' => $b->block_index, 'kind' => $b->kind, 'task_id' => $b->task_id, 'used' => (bool) $b->used,
                ])->values(),
            ],
            // Cards: hints are public, grades only when the player has learned them
            'cards' => $hasType ? $this->cards->ownedForState($user) : [],
            'hand_slots' => $this->cards->handSlots($user),
            'knowledge' => $hasType ? $this->cards->knowledgeForState($user) : [],
            'deck' => MemoryPair::where('owner_id', $user->id)->orderBy('id')->get(['id', 'text_a', 'text_b'])->values(),
            'minigames' => config('game.available_minigames'),
            // Sprint 3: gear, den items, Bestiary, exploring, the shop and the workshop
            'gear' => $this->gear->state($user),
            'den' => $this->den->state($user),
            'bestiary' => $this->bestiary->entries($user),
            'areas' => $this->loot->areas($user),
            'explore' => [
                'pity' => (int) $user->pity_counter, 'pity_after' => (int) \App\Support\Balance::get('loot.pity_after', 12),
                'free_blocks' => $this->loot->freeBlocksLeft($user),
            ],
            'shop' => $this->shop->view($user),
            'craft' => [
                'upgrade_copies' => (int) \App\Support\Balance::get('craft.upgrade_copies', 3), 'upgrade_max' => (int) \App\Support\Balance::get('craft.upgrade_max', 3),
                'fuse_count' => (int) \App\Support\Balance::get('craft.fuse_count', 3),
                'fuse_cost' => ['common' => (int) \App\Support\Balance::get('craft.fuse_cost.common', 20), 'uncommon' => (int) \App\Support\Balance::get('craft.fuse_cost.uncommon', 60)],
                'shards_per_point' => (int) \App\Support\Balance::get('craft.shards_per_point', 5),
            ],
            // Sprint 4
            'tree' => $this->tree->state($user),
            'buddy' => $this->buddies->state($user),
            'practice' => $this->practice->state($user),
            'forecast' => $hasType ? $this->forecast->state($user) : [],
            'active_session_id' => $active?->id,
        ];
    }
}
