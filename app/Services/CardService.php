<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\Card;
use App\Models\CardKnowledge;
use App\Models\Task;
use App\Models\User;
use App\Models\UserCard;
use App\Support\Balance;
use App\Support\CardMath;
use App\Support\Complication;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Method cards: the starter hand, choosing a hand, playing cards before a roll,
 * the HIDDEN effectiveness grades, and what the player has learned.
 *
 * Rule that must never break: a grade the player has not learned is never sent to the browser.
 */
class CardService
{
    /** grade name => roll modifier (table grade_modifiers) */
    public function gradeTable(): array
    {
        return DB::table('grade_modifiers')->pluck('modifier', 'grade')->map(fn ($m) => (int) $m)->all();
    }

    /** Gives the 5 starter cards to a new player. The first 3 start in the hand. Safe to call twice. */
    public function grantStarter(User $user): void
    {
        if (UserCard::where('user_id', $user->id)->exists()) {
            return;
        }
        $slot = 0;
        foreach (Card::where('starter', true)->orderBy('sort_order')->get() as $card) {
            $inHand = $slot < $this->handSlots($user) && $slot < 3;
            UserCard::create([
                'user_id' => $user->id, 'card_id' => $card->id, 'level' => 1,
                'in_hand' => $inHand, 'slot_index' => $inHand ? $slot : null,
            ]);
            if ($inHand) {
                $slot++;
            }
        }
    }

    /** Players made in Sprint 1 have a type but no cards yet. This gives them the starter cards. */
    public function ensureStarterCards(User $user): void
    {
        if ($user->procrastinator_type_id) {
            $this->grantStarter($user);
        }
    }

    /** Hand size for the player's level (3, 4 or 5), from the unlocks table. */
    public function handSlots(User $user): int
    {
        $levels = DB::table('unlocks')->where('unlock_type', 'hand_slots')->pluck('value', 'level')->map(fn ($v) => (int) $v)->all();
        return CardMath::handSlots(max(1, (int) $user->level), $levels ?: [1 => 3]);
    }

    public function nextRollNumber(User $user): int
    {
        return (int) $user->roll_count + 1;
    }

    public function isAvailable(UserCard $uc, int $nextRoll): bool
    {
        return CardMath::isAvailable((int) $uc->cooldown_until, $nextRoll);
    }

    /** The cards in the player's hand, in slot order. */
    public function hand(User $user): Collection
    {
        return UserCard::with('card')->where('user_id', $user->id)->where('in_hand', true)->orderBy('slot_index')->get();
    }

    /** Choose which owned cards are in the hand (at most the number of hand slots). */
    public function setHand(User $user, array $userCardIds): void
    {
        $ids = array_values(array_map('intval', $userCardIds));
        if (count($ids) !== count(array_unique($ids))) {
            throw new GameRuleException('duplicate_card');
        }
        if (count($ids) > $this->handSlots($user)) {
            throw new GameRuleException('hand_full');
        }
        $owned = UserCard::where('user_id', $user->id)->whereIn('id', $ids)->pluck('id')->all();
        if (count($owned) !== count($ids)) {
            throw new GameRuleException('card_not_owned');
        }
        DB::transaction(function () use ($user, $ids) {
            UserCard::where('user_id', $user->id)->update(['in_hand' => false, 'slot_index' => null]);
            foreach ($ids as $slot => $id) {
                UserCard::where('user_id', $user->id)->where('id', $id)->update(['in_hand' => true, 'slot_index' => $slot]);
            }
        });
    }

    /** The hidden grade of a card for a cause. */
    public function gradeOf(int $cardId, int $causeId): string
    {
        return (string) DB::table('card_effectiveness')->where('card_id', $cardId)->where('cause_id', $causeId)->value('grade');
    }

    /** card_id => true for every (card, cause) the player has learned. */
    public function knownSet(User $user, int $causeId): array
    {
        return CardKnowledge::where('user_id', $user->id)->where('cause_id', $causeId)->pluck('grade', 'card_id')->all();
    }

    /**
     * Checks the chosen cards and works out their modifiers.
     * Returns the cards with BOTH the true modifier (server only) and the shown modifier (safe to send).
     */
    public function evaluate(User $user, Task $task, array $userCardIds, ?int $secondCause = null): array
    {
        $ids = array_values(array_map('intval', $userCardIds));
        if (count($ids) !== count(array_unique($ids))) {
            throw new GameRuleException('duplicate_card');
        }
        $maxPlay = (int) Balance::get('card.max_play', 3);
        if (count($ids) > min($maxPlay, $this->handSlots($user))) {
            throw new GameRuleException('too_many_cards');
        }

        $played = UserCard::with('card')->where('user_id', $user->id)->whereIn('id', $ids)->get()->keyBy('id');
        $table = $this->gradeTable();
        $known = $this->knownSet($user, (int) $task->cause_id);
        $knownSecond = $secondCause ? $this->knownSet($user, $secondCause) : [];
        $nextRoll = $this->nextRollNumber($user);
        $unknownMod = (int) Balance::get('card.unknown_mod', 1);
        $l3 = (int) Balance::get('card.level3_bonus', 1);
        $l5 = (int) Balance::get('card.level5_bonus', 1);

        $cards = [];
        foreach ($ids as $id) {
            $uc = $played->get($id);
            if (!$uc) {
                throw new GameRuleException('card_not_owned');
            }
            if (!$uc->in_hand) {
                throw new GameRuleException('card_not_in_hand');
            }
            if (!$this->isAvailable($uc, $nextRoll)) {
                throw new GameRuleException('card_cooling_down');
            }
            $grade = $this->gradeOf($uc->card_id, (int) $task->cause_id);
            $true = CardMath::cardModifier($grade, (int) $uc->level, $table, $l3, $l5);
            $isKnown = array_key_exists($uc->card_id, $known);
            $second = null;
            if ($secondCause) {
                $grade2 = $this->gradeOf($uc->card_id, $secondCause);
                $mod2 = CardMath::cardModifier($grade2, (int) $uc->level, $table, $l3, $l5);
                $second = ['cause_id' => $secondCause, 'grade' => $grade2, 'modifier' => $mod2, 'known' => array_key_exists($uc->card_id, $knownSecond)];
            }
            $first = $true;
            if ($second) {
                $true = Complication::combine($first, $second['modifier']);
                $isKnown = $isKnown && $second['known'];      // the sum is only shown when BOTH grades are learned
            }
            $cards[] = [
                'first_modifier' => $first, 'second' => $second,
                'user_card_id' => $uc->id, 'card_id' => $uc->card_id, 'name' => $uc->card->name,
                'known' => $isKnown, 'grade' => $grade, 'true_modifier' => $true, 'branch' => $uc->card->branch,
                'shown_modifier' => $isKnown ? $true : $unknownMod,
            ];
        }
        return $cards;
    }

    /** What the browser may see before the roll: no grades, only what the player has learned. */
    public function publicView(array $evaluated): array
    {
        return array_map(fn ($c) => [
            'user_card_id' => $c['user_card_id'], 'card_id' => $c['card_id'], 'name' => $c['name'],
            'known' => $c['known'], 'grade' => $c['known'] && !($c['second'] ?? null) ? $c['grade'] : null, 'modifier' => $c['known'] ? $c['shown_modifier'] : null,
        ], $evaluated);
    }

    /**
     * After the roll: save what the player learned, start the cooldowns, and return the reveal list.
     * $rollNumber is the number of this roll (the player's roll count after this roll).
     */
    public function revealAndCooldown(User $user, Task $task, array $evaluated, int $rollNumber): array
    {
        $cooldown = (int) Balance::get('card.cooldown', 2);
        $reveal = [];
        foreach ($evaluated as $c) {
            // one lesson per cause: a complication teaches two grades at once
            $lessons = [['cause_id' => (int) $task->cause_id, 'grade' => $c['grade'], 'modifier' => $c['first_modifier'] ?? $c['true_modifier']]];
            if ($c['second'] ?? null) {
                $lessons[] = ['cause_id' => $c['second']['cause_id'], 'grade' => $c['second']['grade'], 'modifier' => $c['second']['modifier']];
            }
            foreach ($lessons as $l) {
                $row = CardKnowledge::firstOrCreate(['user_id' => $user->id, 'card_id' => $c['card_id'], 'cause_id' => $l['cause_id']], ['grade' => $l['grade']]);
                $reveal[] = [
                    'user_card_id' => $c['user_card_id'], 'card_id' => $c['card_id'], 'name' => $c['name'],
                    'cause_id' => $l['cause_id'], 'grade' => $l['grade'], 'modifier' => $l['modifier'], 'new' => $row->wasRecentlyCreated,
                ];
            }
            UserCard::where('id', $c['user_card_id'])->update(['cooldown_until' => CardMath::cooldownUntil($rollNumber, $cooldown)]);
        }
        return $reveal;
    }

    /** The cards the player owns, for the dresser. Hints are shown, grades only when learned. */
    public function ownedForState(User $user): array
    {
        $nextRoll = $this->nextRollNumber($user);
        return UserCard::with('card')->where('user_id', $user->id)->get()->sortBy(fn ($uc) => $uc->card->sort_order)->values()->map(fn ($uc) => [
            'id' => $uc->id, 'card_id' => $uc->card_id, 'code' => $uc->card->code, 'name' => $uc->card->name, 'technique' => $uc->card->technique,
            'rarity' => $uc->card->rarity, 'branch' => $uc->card->branch, 'flavor' => $uc->card->flavor,
            'hint_strong' => $uc->card->hint_strong, 'hint_weak' => $uc->card->hint_weak, 'icon' => $uc->card->icon,
            'level' => (int) $uc->level, 'shards' => (int) $uc->shards, 'in_hand' => (bool) $uc->in_hand, 'slot' => $uc->slot_index,
            'cooldown_left' => max(0, (int) $uc->cooldown_until - $nextRoll + 1),
        ])->all();
    }

    /** What the player has learned: [{card_id, cause_id, grade}] */
    public function knowledgeForState(User $user): array
    {
        return CardKnowledge::where('user_id', $user->id)->get(['card_id', 'cause_id', 'grade'])->map(fn ($k) => [
            'card_id' => $k->card_id, 'cause_id' => $k->cause_id, 'grade' => $k->grade,
        ])->all();
    }

    /**
     * The player's hand as shown in the dice scene, for this task's cause.
     * 'known' tells whether the player has already learned how this card does against this cause.
     */
    public function handView(User $user, Task $task, ?int $secondCause = null): array
    {
        $known = $this->knownSet($user, (int) $task->cause_id);
        $table = $this->gradeTable();
        $nextRoll = $this->nextRollNumber($user);
        $l3 = (int) Balance::get('card.level3_bonus', 1);
        $l5 = (int) Balance::get('card.level5_bonus', 1);

        $knownSecond = $secondCause ? $this->knownSet($user, $secondCause) : [];

        return $this->hand($user)->map(function (UserCard $uc) use ($known, $knownSecond, $secondCause, $table, $nextRoll, $l3, $l5, $task) {
            $isKnown = array_key_exists($uc->card_id, $known) && (!$secondCause || array_key_exists($uc->card_id, $knownSecond));
            $mod = fn (string $grade) => CardMath::cardModifier($grade, (int) $uc->level, $table, $l3, $l5);
            return [
                'user_card_id' => $uc->id, 'card_id' => $uc->card_id, 'name' => $uc->card->name, 'rarity' => $uc->card->rarity,
                'icon' => $uc->card->icon, 'flavor' => $uc->card->flavor, 'branch' => $uc->card->branch, 'hint_strong' => $uc->card->hint_strong,
                'hint_weak' => $uc->card->hint_weak, 'level' => (int) $uc->level,
                'available' => $this->isAvailable($uc, $nextRoll),
                'cooldown_left' => max(0, (int) $uc->cooldown_until - $nextRoll + 1),
                'known' => $isKnown,
                // only a learned grade is ever sent
                'grade' => $isKnown && !$secondCause ? $known[$uc->card_id] : null,
                'modifier' => !$isKnown ? null : ($secondCause
                    ? Complication::combine($mod($known[$uc->card_id]), $mod($knownSecond[$uc->card_id]))
                    : $mod($known[$uc->card_id])),
            ];
        })->values()->all();
    }
}
