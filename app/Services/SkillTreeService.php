<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\User;
use App\Models\UserCard;
use App\Support\Balance;
use App\Support\SkillMath;
use Illuminate\Support\Facades\DB;

/**
 * The skill tree: spend skill points to level cards. Points spent in a branch unlock that branch's perk.
 * Card levels are the only record, so the points spent can never disagree with the cards.
 */
class SkillTreeService
{
    /** Spends skill points to raise one card by one level. All or nothing. */
    public function levelUp(User $user, int $userCardId): array
    {
        return DB::transaction(function () use ($user, $userCardId) {
            $uc = UserCard::with('card')->where('user_id', $user->id)->lockForUpdate()->find($userCardId);
            if (!$uc) {
                throw new GameRuleException('card_not_owned');
            }
            if (!in_array($uc->card->branch, SkillMath::BRANCHES, true)) {
                throw new GameRuleException('card_cannot_level');
            }
            if ((int) $uc->level >= (int) Balance::get('skill.max_level', 5)) {
                throw new GameRuleException('card_max_level');
            }
            $cost = (int) Balance::get('skill.cost', 1);
            // the WHERE keeps the points from ever going below zero, even with two requests at once
            $paid = User::whereKey($user->id)->where('skill_points', '>=', $cost)->decrement('skill_points', $cost);
            if (!$paid) {
                throw new GameRuleException('no_skill_points');
            }
            $uc->increment('level');
            $user->refresh();

            return ['ok' => true, 'level' => (int) $uc->level, 'skill_points' => (int) $user->skill_points];
        });
    }

    /** branch => skill points spent in it */
    public function branchPoints(User $user): array
    {
        $points = array_fill_keys(SkillMath::BRANCHES, 0);
        $cost = (int) Balance::get('skill.cost', 1);
        foreach (UserCard::with('card')->where('user_id', $user->id)->where('level', '>', 1)->get() as $uc) {
            if (isset($points[$uc->card->branch])) {
                $points[$uc->card->branch] += ((int) $uc->level - 1) * $cost;
            }
        }
        return $points;
    }

    /** Has the player unlocked the perk of this branch? */
    public function hasPerk(User $user, string $branch): bool
    {
        return ($this->branchPoints($user)[$branch] ?? 0) >= (int) Balance::get('skill.perk_at', 5);
    }

    /** Everything the tree page needs. */
    public function state(User $user): array
    {
        $need = (int) Balance::get('skill.perk_at', 5);
        $points = $this->branchPoints($user);

        return [
            'max_level' => (int) Balance::get('skill.max_level', 5),
            'cost' => (int) Balance::get('skill.cost', 1),
            'perk_at' => $need,
            'branches' => array_map(fn ($b) => ['branch' => $b, 'points' => $points[$b], 'perk' => $points[$b] >= $need], SkillMath::BRANCHES),
        ];
    }
}
