<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\Balance;
use App\Support\BacklogMath;

/** Counts pending and overdue tasks and turns them into the backlog penalty (see BacklogMath). */
class BacklogService
{
    public function __construct(private DenService $den)
    {
    }

    public function counts(User $user): array
    {
        $rows = Task::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return ['pending' => (int) ($rows['pending'] ?? 0), 'overdue' => (int) ($rows['overdue'] ?? 0)];
    }

    public function penalty(User $user, ?int $calm = null): int
    {
        $calm ??= (int) ($user->type?->base_calm ?? 0);
        $c = $this->counts($user);
        $penalty = BacklogMath::penalty($c['pending'], $c['overdue'], $calm, (int) Balance::get('backlog.cap', 10));
        return max(0, $penalty - $this->den->bonuses($user)['backlog_reduction']);   // the Tidy Desk
    }

    /**
     * Everything the browser needs to show the backlog: counts, the penalty, what it does to the next task,
     * and which paper-pile picture (0 to 5) to draw on the desk.
     */
    public function summary(User $user, ?int $calm = null): array
    {
        $calm ??= (int) ($user->type?->base_calm ?? 0);
        $c = $this->counts($user);
        $penalty = $this->penalty($user, $calm);

        return [
            'pending' => $c['pending'], 'overdue' => $c['overdue'], 'weight' => $c['pending'] + 2 * $c['overdue'],
            'penalty' => $penalty,
            'pile_stage' => $penalty === 0 ? 0 : min(5, (int) ceil($penalty / 2)),
            'effects' => [
                'extra_distractions' => intdiv($penalty, 2),
                'focus_penalty' => (int) Balance::get('focus.backlog_cost', 2) * $penalty,
                'roll_penalty' => intdiv($penalty, 2),
                'extra_damage' => intdiv($penalty, 2),
            ],
        ];
    }
}
