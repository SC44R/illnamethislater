<?php

namespace App\Services;

use App\Models\FateRoll;
use App\Models\TaskSession;
use App\Support\Balance;
use Illuminate\Support\Facades\DB;

/** Applies the result of a Fate Roll: Flow, Slip, or start the minigame. */
class OutcomeService
{
    public function __construct(
        private MinigameFactory $factory,
        private MinigameService $minigames,
        private RewardService $rewards,
        private CardService $cards,
        private DenService $den,
        private NudgeService $buddies
    ) {
    }

    public function apply(TaskSession $session, array $roll): array
    {
        return DB::transaction(function () use ($session, $roll) {
            $user = $session->user;
            $task = $session->task;
            $band = $roll['band'];
            $base = (int) Balance::get("size.{$task->size}.xp");

            // This roll is the player's next roll. Played cards learn their grade and cool down.
            $rollNumber = $this->cards->nextRollNumber($user);
            $user->forceFill(['roll_count' => $rollNumber])->save();
            $reveal = $this->cards->revealAndCooldown($user, $task, $roll['cards_eval'] ?? [], $rollNumber);

            if (!empty($roll['buff_id'])) {
                $this->buddies->useBuff($roll['buff_id']);   // a cheer works once
            }

            $fate = FateRoll::create([
                'task_session_id' => $session->id, 'd20' => $roll['d20'], 'modifiers' => $roll['modifiers'],
                'total' => $roll['total'], 'band' => $band, 'cards' => $reveal,
            ]);

            if ($band === 'flow') {
                // Autocomplete: a buddy "completed it for you" (you owe them), or without a buddy the task is cancelled.
                $xp = (int) round($base * (float) Balance::get('reward.flow_mult', 0.5));
                $coins = (int) round($xp / 2);
                $xp = $this->den->boostXp($user, $xp);
                $helper = $this->buddies->helper($user, (int) $session->seed, (int) Balance::get('buddy.friend_flow_chance', 100));
                $scene = $helper ? 'friend_completed' : 'task_cancelled';
                if ($helper) {
                    $task->update(['status' => 'done', 'completed_at' => now()]);
                    $this->buddies->owe($user, $helper);
                } else {
                    $task->update(['status' => 'cancelled']);
                }
                $user->forceFill(['last_flow_date' => $user->game_date, 'slip_streak' => 0])->save();
                $this->finishWithoutMinigame($session, 'flow', $scene, $xp, $coins);
                if ($helper) {
                    $session->update(['reward_info' => $session->reward_info + ['friend' => $helper->name]]);
                }
                $fate->update(['outcome_code' => $scene]);
                return ['type' => 'flow', 'scene' => $scene, 'reveal' => $reveal, 'summary' => $this->minigames->summary($session->refresh())];
            }

            if ($band === 'slip') {
                // Auto lose. The task stays pending and the player gets 25% effort XP.
                $xp = $this->den->boostXp($user, (int) round($base * (float) Balance::get('reward.slip_mult', 0.25)));
                if ($task->status === 'open') {
                    $task->update(['status' => 'pending']);
                }
                $user->forceFill(['slip_streak' => $user->slip_streak + 1])->save();
                $this->finishWithoutMinigame($session, 'slip', 'slip_generic', $xp, 0);
                $fate->update(['outcome_code' => 'slip_generic']);
                return ['type' => 'slip', 'scene' => 'slip_generic', 'reveal' => $reveal, 'summary' => $this->minigames->summary($session->refresh())];
            }

            // Easy, Normal or Hard: the minigame plays.
            $user->forceFill(['slip_streak' => 0])->save();
            $fate->update(['outcome_code' => 'play']);
            return ['type' => 'play', 'reveal' => $reveal, 'config' => $this->factory->build($session, $band)];
        });
    }

    private function finishWithoutMinigame(TaskSession $session, string $state, string $outcome, int $xp, int $coins): void
    {
        $info = $this->rewards->grant($session->user, $xp, $coins);
        $session->update([
            'band' => $session->band ?: $state, 'state' => $state, 'outcome_code' => $outcome,
            'xp_awarded' => $xp, 'coins_awarded' => $coins, 'stars' => 0, 'ended_at' => now(), 'reward_info' => $info,
        ]);
        $session->block?->update(['used' => true]);
    }
}
