<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskSession;
use App\Models\User;
use App\Support\Balance;
use App\Support\FateDice;
use App\Support\SeededRandom;
use App\Support\SkillMath;

/**
 * The Fate Roll. This is the ONE place that holds the roll formula:
 *
 *   total = d20 + cards (cap +8) + chain + skill perk + floor(Drive / 3) + gear luck + buffs + pity - floor(backlog / 2) - IOU
 *
 * Cards come from CardService and gear luck from GearService (through the stats). The Encouraged buff and the IOU come from NudgeService.
 */
class DiceService
{
    public function __construct(private StatsService $stats, private CardService $cards, private SkillTreeService $tree, private NudgeService $buddies)
    {
    }

    public function thresholds(): array
    {
        return [
            'hard' => (int) Balance::get('dice.hard_min', 2),
            'normal' => (int) Balance::get('dice.normal_min', 8),
            'easy' => (int) Balance::get('dice.easy_min', 15),
            'flow' => (int) Balance::get('dice.flow_min', 20),
        ];
    }

    /** The list of modifiers, each with a code and a value. */
    public function modifiers(User $user, array $stats, int $cardModifier = 0, array $played = [], ?Task $task = null): array
    {
        $branches = array_column($played, 'branch');
        $chain = SkillMath::chainBonus($branches, (int) Balance::get('skill.chain_step', 1));
        $perk = (in_array('Starting', $branches, true) && $this->tree->hasPerk($user, 'Starting'))
            ? (int) Balance::get('skill.starting_roll', 1) : 0;
        $pityAfter = $this->tree->hasPerk($user, 'Recovering')
            ? (int) Balance::get('skill.recovering_pity_after', 1) : (int) Balance::get('dice.pity_after', 2);

        $pity = $user->slip_streak >= $pityAfter ? (int) Balance::get('dice.pity_bonus', 4) : 0;

        return [
            ['code' => 'drive', 'value' => intdiv($stats['drive'], 3)],
            ['code' => 'cards', 'value' => FateDice::capCards($cardModifier, (int) Balance::get('dice.card_cap', 8))],
            ['code' => 'chain', 'value' => $chain],
            ['code' => 'perk', 'value' => $perk],
            ['code' => 'gear', 'value' => (int) ($stats['luck'] ?? 0)],
            ['code' => 'buff', 'value' => $this->buddies->buffFor($user, $task) ? (int) Balance::get('buddy.encouraged', 2) : 0],
            ['code' => 'pity', 'value' => $pity],
            ['code' => 'backlog', 'value' => -intdiv($stats['backlog_penalty'], 2)],
            ['code' => 'iou', 'value' => $this->buddies->owesSomeone($user) ? -(int) Balance::get('buddy.iou', 2) : 0],
        ];
    }

    /**
     * Odds shown before the roll. Cards the player has not tested yet count as an average (+1), and
     * the answer never contains a grade the player has not learned.
     */
    public function preview(User $user, ?Task $task = null, array $cardIds = [], ?int $secondCause = null): array
    {
        $evaluated = ($task && $cardIds) ? $this->cards->evaluate($user, $task, $cardIds, $secondCause) : [];
        $shownTotal = array_sum(array_column($evaluated, 'shown_modifier'));

        $mods = $this->modifiers($user, $this->stats->compute($user), $shownTotal, $evaluated, $task);
        $total = array_sum(array_column($mods, 'value'));

        return [
            'modifiers' => $mods, 'total_modifier' => $total, 'odds' => FateDice::odds($total, $this->thresholds()),
            'cards' => $this->cards->publicView($evaluated),
        ];
    }

    /** Rolls the d20 from the session seed, so the roll can be replayed and the browser cannot choose it. */
    public function roll(TaskSession $session, array $cardIds = []): array
    {
        $user = $session->user;
        $evaluated = $cardIds ? $this->cards->evaluate($user, $session->task, $cardIds, $session->complication_cause_id) : [];
        $trueTotal = array_sum(array_column($evaluated, 'true_modifier'));      // the real effect, with hidden grades

        $mods = $this->modifiers($user, $this->stats->compute($user), $trueTotal, $evaluated, $session->task);
        $buff = $this->buddies->buffFor($user, $session->task);
        $modTotal = array_sum(array_column($mods, 'value'));

        $rng = new SeededRandom(((int) $session->seed) ^ 0x0D20D20);
        $d20 = $rng->int(1, 20);
        if (app()->isLocal() && session()->has('dev_d20')) {
            $d20 = (int) session()->pull('dev_d20');   // developer helper, see routes/web.php
        }
        $total = $d20 + $modTotal;
        $band = FateDice::bandFor($d20, $total, $this->thresholds());
        $notes = [];

        // Only one Flow per game day: a second Flow becomes Easy.
        if ($band === 'flow' && $user->last_flow_date && $user->game_date && $user->last_flow_date->isSameDay($user->game_date)) {
            $band = 'easy';
            $notes[] = 'flow_capped';
        }

        // Optional rule: the first roll of the day cannot be a natural-1 Slip.
        if ($band === 'slip' && $d20 === 1 && (int) Balance::get('dice.safe_first_roll', 0) === 1) {
            $rolledToday = TaskSession::where('user_id', $user->id)->whereDate('game_date', $session->game_date)->has('roll')->exists();
            if (!$rolledToday) {
                $band = 'hard';
                $notes[] = 'safe_first_roll';
            }
        }

        return [
            'd20' => $d20, 'modifiers' => $mods, 'modifier_total' => $modTotal, 'total' => $total, 'band' => $band,
            'notes' => $notes, 'cards_eval' => $evaluated, 'buff_id' => $buff?->id,
        ];
    }
}
