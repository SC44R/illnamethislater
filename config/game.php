<?php

/*
 | Default game numbers. The seeder copies these into the balance_config table,
 | and the game reads the database first (App\Support\Balance), so you can tune
 | the game by editing rows, without changing code.
 */
return [
    'timezone' => 'Asia/Dhaka',   // due dates follow the real calendar here
    'dice' => [
        'hard_min' => 2, 'normal_min' => 8, 'easy_min' => 15, 'flow_min' => 20,
        'card_cap' => 8,          // maximum total from cards (cards arrive in Sprint 2)
        'pity_after' => 2,        // Slips in a row before the pity bonus
        'pity_bonus' => 4,
        'flow_per_day' => 1,
        'safe_first_roll' => 0,   // 1 = the first roll of the day cannot be a natural-1 Slip
    ],
    'size' => [
        // rounds = Beat Click hits, stages = Focus Tuner stages, pairs = Memory Match pairs
        'small'  => ['rounds' => 6,  'stages' => 2, 'pairs' => 6,  'cols' => 4, 'distractions' => 2, 'xp' => 20, 'start_cost' => 10],
        'medium' => ['rounds' => 10, 'stages' => 3, 'pairs' => 10, 'cols' => 5, 'distractions' => 4, 'xp' => 35, 'start_cost' => 15],
        'large'  => ['rounds' => 15, 'stages' => 5, 'pairs' => 15, 'cols' => 6, 'distractions' => 6, 'xp' => 60, 'start_cost' => 20],
    ],
    'tier' => [
        1 => ['window' => 3000, 'damage' => 4,  'min_level' => 1],
        2 => ['window' => 2500, 'damage' => 8,  'min_level' => 2],
        3 => ['window' => 2000, 'damage' => 12, 'min_level' => 4],
    ],
    'band' => [
        'easy'   => ['difficulty' => -1, 'distractions' => -2, 'focus' => 10],
        'normal' => ['difficulty' => 0,  'distractions' => 0,  'focus' => 0],
        'hard'   => ['difficulty' => 1,  'distractions' => 2,  'focus' => -10],
    ],
    'focus' => ['per_level' => 5, 'backlog_cost' => 2, 'min' => 30],
    'backlog' => ['cap' => 10],
    'reward' => ['flow_mult' => 0.5, 'slip_mult' => 0.25, 'fail_mult' => 0.25, 'star3' => 0.7, 'star2' => 0.4],
    'distraction' => ['start' => 0.15, 'end' => 0.90, 'min_gap' => 0.10, 'calm_ms' => 200, 'calm_cap_ms' => 2000, 'grace_ms' => 300],
    'beat_click' => ['perfect' => 10, 'good' => 6, 'combo_bonus' => 2, 'max_extra_rounds' => 3, 'points_per_round' => 10],
    'available_minigames' => ['beat_click', 'focus_tuner', 'memory_match'],

    // ---- Sprint 2 ----
    'card' => ['max_play' => 3, 'cooldown' => 2, 'unknown_mod' => 1, 'level3_bonus' => 1, 'level5_bonus' => 1],
    'xp' => ['curve_base' => 60, 'curve_step' => 40, 'level_cap' => 10, 'diff2' => 1.2, 'diff3' => 1.5, 'star2' => 1.15, 'star3' => 1.3],
    'focus_tuner' => ['stage_points' => 10, 'steady_drain' => 35, 'steady_regen' => 20, 'miss_decay' => 0.5],
    // ---- Sprint 3 ----
    'loot' => ['rarity' => ['common' => 70, 'uncommon' => 25, 'rare' => 5], 'pity_after' => 12, 'min_items' => 1, 'max_items' => 2],
    'areas' => [   // level that unlocks the area, and how often each kind of loot comes from it
        'library' => ['level' => 1, 'weights' => ['gear' => 60, 'card' => 30, 'den' => 10]],
        'cafe'    => ['level' => 3, 'weights' => ['den' => 60, 'card' => 30, 'gear' => 10]],
        'park'    => ['level' => 5, 'weights' => ['card' => 70, 'gear' => 15, 'den' => 15]],
    ],
    'shop' => ['items' => 6, 'price' => ['common' => 30, 'uncommon' => 80, 'rare' => 200]],
    'craft' => ['upgrade_copies' => 3, 'upgrade_max' => 3, 'fuse_count' => 3, 'fuse_cost' => ['common' => 20, 'uncommon' => 60], 'shards_per_point' => 5],
    'bestiary' => ['first_beat_xp' => 5],
    // ---- Sprint 4 ----
    'den' => [
        'base_slots' => 4,          // more slots come from the unlocks table (den_slot)
        'lamp_focus' => 5, 'plant_calm' => 1, 'poster_willpower' => 1,
        'desk_backlog' => 1, 'chair_focus' => 5, 'bookshelf_xp' => 10,   // bookshelf is a percentage
    ],
    'buddy' => [
        'encouraged' => 2,          // roll bonus from a cheer, used once
        'iou' => 2,                 // roll penalty while you owe a friend
        'friend_flow_chance' => 100,   // percent of Flow rolls that are "Friend completed it" when you have a buddy
    ],
    'practice' => [
        'min_level' => 2,           // the Club Room unlocks at this level
        'seconds' => 30,
        'grace_seconds' => 20,      // time allowed for loading and a slow network
        'runs_per_day' => 2,        // daily cap. Each run also uses one free-time block
        // score needed for each medal: Beat Click points, Focus Tuner stages, Memory Match pairs
        'beat_click' => ['bronze' => 60, 'silver' => 100, 'gold' => 150],
        'focus_tuner' => ['bronze' => 1, 'silver' => 2, 'gold' => 3],
        'memory_match' => ['bronze' => 3, 'silver' => 5, 'gold' => 7],
        'skill_points' => ['bronze' => 1, 'silver' => 1, 'gold' => 2],
    ],
    'complication' => ['chance' => 25],     // percent of task attempts that reveal a second cause
    'forecast' => ['top' => 3],             // how many likely distractions the planner shows
    'skill' => [
        'max_level' => 5, 'cost' => 1,          // skill points per card level
        'perk_at' => 5,                         // points spent in one branch to unlock its perk
        'chain_step' => 1,                      // roll bonus per card that follows the branch order
        'starting_roll' => 1,                   // Warm Start: roll bonus when a Starting card is played
        'sustaining_focus' => 10,               // Second Wind: extra max Focus
        'recovering_pity_after' => 1,           // Soft Landing: the Lucky Break bonus after this many Slips
    ],
    'tools' => ['eraser_charges' => 1],
    'memory' => ['pair_points' => 10, 'budget_3_stars' => 2, 'budget_2_stars' => 3, 'max_custom_pairs' => 40],
];
