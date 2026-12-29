<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Buff;
use App\Models\DayPlan;
use App\Models\Friendship;
use App\Models\Iou;
use App\Models\Nudge;
use App\Models\Task;
use App\Models\User;
use App\Support\SeededRandom;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Buddies: friend requests, icon-only cheers (the Encouraged buff) and IOUs.
 * Privacy: a friend sees the block, type and size of your tasks today, never their titles.
 */
class NudgeService
{
    public const ICONS = ['heart', 'thumbs_up', 'star', 'flame', 'hand', 'flag'];

    public function __construct(private PlannerService $planner)
    {
    }

    /* ---------------------------------------------------------------- friends */

    private function pair(int $a, int $b): array
    {
        return ['user_low_id' => min($a, $b), 'user_high_id' => max($a, $b)];
    }

    /** Ask another player, by email, to be your buddy. If they already asked you, you become buddies. */
    public function request(User $user, string $email): string
    {
        $other = User::where('email', $email)->first();
        if (!$other) {
            throw new GameRuleException('player_not_found');
        }
        if ($other->id === $user->id) {
            throw new GameRuleException('cannot_befriend_self');
        }
        $row = Friendship::where($this->pair($user->id, $other->id))->first();
        if (!$row) {
            Friendship::create($this->pair($user->id, $other->id) + ['requested_by' => $user->id]);
            return 'pending';
        }
        if ($row->status === 'accepted') {
            throw new GameRuleException('already_friends');
        }
        if ((int) $row->requested_by === $user->id) {
            throw new GameRuleException('already_requested');
        }
        $row->update(['status' => 'accepted']);
        return 'accepted';
    }

    /** Accept or decline a request somebody sent to you. */
    public function respond(User $user, int $friendshipId, bool $accept): void
    {
        $row = Friendship::where('status', 'pending')->where('requested_by', '!=', $user->id)
            ->where(fn ($q) => $q->where('user_low_id', $user->id)->orWhere('user_high_id', $user->id))->find($friendshipId);
        if (!$row) {
            throw new GameRuleException('request_not_found');
        }
        $accept ? $row->update(['status' => 'accepted']) : $row->delete();
    }

    /** @return int[] ids of accepted buddies */
    public function friendIds(User $user): array
    {
        return Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where('user_low_id', $user->id)->orWhere('user_high_id', $user->id))->orderBy('id')->get()
            ->map(fn ($f) => (int) ($f->user_low_id === $user->id ? $f->user_high_id : $f->user_low_id))->all();
    }

    /* ---------------------------------------------------------------- cheers */

    /** The friend's task blocks today that still have an unfinished task. Read only: never creates their plan. */
    private function todaysTasks(User $friend): array
    {
        $plan = DayPlan::with('blocks.task')->where('user_id', $friend->id)
            ->whereDate('game_date', $this->planner->gameDate($friend)->toDateString())->first();

        return $plan ? $plan->blocks->filter(fn ($b) => $b->kind === 'task' && !$b->used && $b->task
            && in_array($b->task->status, ['open', 'pending', 'overdue'], true))->sortBy('block_index')->values()->all() : [];
    }

    /** Send one icon to a buddy, about one task (or about nothing in particular). Also pays back any IOU to them. */
    public function cheer(User $user, int $friendId, string $icon, int $taskId = 0): array
    {
        if (!in_array($friendId, $this->friendIds($user), true)) {
            throw new GameRuleException('not_friends');
        }
        if (!in_array($icon, self::ICONS, true)) {
            throw new GameRuleException('bad_icon');
        }
        $friend = User::findOrFail($friendId);
        if ($taskId && !Task::where('user_id', $friend->id)->whereIn('status', ['open', 'pending', 'overdue'])->whereKey($taskId)->exists()) {
            throw new GameRuleException('task_not_available');
        }
        $date = $this->planner->gameDate($friend)->toDateString();

        return DB::transaction(function () use ($user, $friend, $icon, $taskId, $date) {
            if (Nudge::where(['from_user_id' => $user->id, 'to_user_id' => $friend->id, 'task_id' => $taskId])->whereDate('game_date', $date)->exists()) {
                // The daily limit must not trap an IOU: pay it back, but give no second buff.
                if (Iou::where('user_id', $user->id)->where('friend_id', $friend->id)->whereNull('cleared_at')->update(['cleared_at' => now()])) {
                    return ['ok' => true, 'iou_cleared' => true];
                }
                throw new GameRuleException('already_cheered');
            }
            try {
                $nudge = Nudge::create(['from_user_id' => $user->id, 'to_user_id' => $friend->id, 'task_id' => $taskId, 'game_date' => $date, 'icon' => $icon]);
            } catch (UniqueConstraintViolationException) {
                throw new GameRuleException('already_cheered');
            }
            Buff::create(['user_id' => $friend->id, 'nudge_id' => $nudge->id, 'task_id' => $taskId]);
            $cleared = Iou::where('user_id', $user->id)->where('friend_id', $friend->id)->whereNull('cleared_at')->update(['cleared_at' => now()]);

            return ['ok' => true, 'iou_cleared' => $cleared > 0];
        });
    }

    /* ---------------------------------------------------------------- buff and IOU, used by the Fate Roll */

    /** The unused Encouraged buff that fits this task, if any. Cheers never stack. */
    public function buffFor(User $user, ?Task $task): ?Buff
    {
        $live = Task::where('user_id', $user->id)->whereIn('status', ['open', 'pending', 'overdue'])->pluck('id');

        return Buff::where('user_id', $user->id)->whereNull('used_at')
            ->where(fn ($q) => $q->whereIn('task_id', $task ? [0, $task->id] : [0])->orWhereNotIn('task_id', $live))
            ->orderByRaw('task_id = ? desc', [$task?->id ?? 0])->orderBy('id')->first();
    }

    public function useBuff(int $buffId): void
    {
        Buff::whereKey($buffId)->whereNull('used_at')->update(['used_at' => now()]);
    }

    public function owesSomeone(User $user): bool
    {
        return Iou::where('user_id', $user->id)->whereNull('cleared_at')->exists();
    }

    /** A buddy who "completes the task for you", or null. The session seed decides, so it can be replayed. */
    public function helper(User $user, int $seed, int $chance): ?User
    {
        $ids = $this->friendIds($user);
        $rng = new SeededRandom($seed ^ 0x0B0DD1E5);
        if (!$ids || $rng->int(1, 100) > $chance) {
            return null;
        }
        return User::find($ids[$rng->int(0, count($ids) - 1)]);
    }

    public function owe(User $user, User $friend): void
    {
        Iou::create(['user_id' => $user->id, 'friend_id' => $friend->id]);
    }

    /* ---------------------------------------------------------------- the phone */

    public function state(User $user): array
    {
        $ids = $this->friendIds($user);
        $owed = Iou::where('user_id', $user->id)->whereNull('cleared_at')->pluck('friend_id')->map(fn ($i) => (int) $i)->all();

        $friends = User::with('type')->whereIn('id', $ids)->orderBy('name')->get()->map(function (User $f) use ($user, $owed) {
            $date = $this->planner->gameDate($f)->toDateString();
            $sent = Nudge::where(['from_user_id' => $user->id, 'to_user_id' => $f->id])->whereDate('game_date', $date)->pluck('task_id')->map(fn ($i) => (int) $i)->all();

            return [
                'id' => $f->id, 'name' => $f->name, 'level' => max(1, (int) $f->level), 'type' => $f->type?->code,
                'you_owe' => in_array($f->id, $owed, true), 'cheered' => in_array(0, $sent, true),
                'tasks' => array_map(fn ($b) => [
                    'id' => $b->task->id, 'block' => $b->block_index, 'type' => $b->task->type, 'size' => $b->task->size,
                    'cheered' => in_array($b->task->id, $sent, true),
                ], $this->todaysTasks($f)),
            ];
        })->values()->all();

        $requests = Friendship::where('status', 'pending')->where('requested_by', '!=', $user->id)
            ->where(fn ($q) => $q->where('user_low_id', $user->id)->orWhere('user_high_id', $user->id))->get()
            ->map(fn ($f) => ['id' => $f->id, 'name' => User::whereKey($f->requested_by)->value('name')])->all();

        $waiting = Buff::where('user_id', $user->id)->whereNull('used_at')->orderByDesc('id')->limit(10)->get();
        $nudges = Nudge::whereIn('id', $waiting->pluck('nudge_id'))->get()->keyBy('id');
        $names = User::whereIn('id', $nudges->pluck('from_user_id'))->pluck('name', 'id');
        $titles = Task::where('user_id', $user->id)->whereIn('status', ['open', 'pending', 'overdue'])
            ->whereIn('id', $waiting->pluck('task_id'))->pluck('title', 'id');

        return [
            'icons' => self::ICONS,
            'friends' => $friends,
            'requests' => $requests,
            'cheers' => $waiting->map(fn ($b) => [
                'from' => $names[$nudges[$b->nudge_id]->from_user_id] ?? '?', 'icon' => $nudges[$b->nudge_id]->icon,
                'task' => $titles[$b->task_id] ?? null,
            ])->values()->all(),
            'owes' => (bool) $owed,
        ];
    }
}
