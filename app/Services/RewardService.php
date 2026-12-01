<?php

namespace App\Services;

use App\Models\User;

/** Pays XP and coins. XP goes through ProgressionService so level-ups and unlocks happen. */
class RewardService
{
    public function __construct(private ProgressionService $progression)
    {
    }

    /** Returns the progress details (level before and after, unlocks ...) for the results screen. */
    public function grant(User $user, int $xp, int $coins): array
    {
        return $this->progression->award($user, $xp, $coins);
    }
}
