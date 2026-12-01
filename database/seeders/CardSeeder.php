<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The 18 method cards and their HIDDEN effectiveness grades for the 11 causes (C1 .. C11).
 * The grades are the team's estimates. Edit them here (or in the card_effectiveness table) and re-run the seeder.
 * Grade values: Extremely Effective +4, Effective +2, Neutral +1, Not effective -2, No effect 0 (table grade_modifiers).
 */
class CardSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Extremely Effective', 4], ['Effective', 2], ['Neutral', 1], ['Not effective', -2], ['No effect', 0]] as [$grade, $mod]) {
            DB::table('grade_modifiers')->updateOrInsert(['grade' => $grade], ['modifier' => $mod, 'created_at' => now(), 'updated_at' => now()]);
        }

        // code, name, technique, rarity, branch, starter, flavor, hint (shines), hint (falters), grades for C1..C11
        $cards = [
            ['if_then_plan', 'If-Then Plan', 'Implementation intention', 'Rare', 'Sustaining', false, 'Decide once, then just follow the script.', 'A blank page and a hesitant start.', 'Empty batteries and a cluttered room.',
                ['Extremely Effective', 'Effective', 'Neutral', 'Effective', 'Effective', 'Effective', 'Effective', 'Effective', 'Neutral', 'Neutral', 'Effective']],
            ['five_minute_start', 'Five-Minute Start', 'Tiny first step / 5-minute rule', 'Common', 'Starting', true, 'Just five minutes. Then see.', 'Dread waiting at the doorway.', 'Temptations that ignore how small your step is.',
                ['Effective', 'Effective', 'Effective', 'Effective', 'Neutral', 'Neutral', 'Neutral', 'Neutral', 'Effective', 'Neutral', 'Neutral']],
            ['chunker', 'Chunker', 'Break the task into small steps', 'Uncommon', 'Starting', false, 'Even a mountain is only pebbles.', 'Heaps too big to see the end of.', 'Pings, buzzes, and glowing screens.',
                ['Effective', 'Extremely Effective', 'Effective', 'Effective', 'Effective', 'No effect', 'No effect', 'Neutral', 'Neutral', 'No effect', 'Neutral']],
            ['phone_lockbox', 'Phone Lockbox', 'Remove the trigger', 'Uncommon', 'Sustaining', false, 'Out of sight, out of mind.', 'Buzzing and pinging.', 'Worries that live inside your own head.',
                ['No effect', 'No effect', 'No effect', 'No effect', 'No effect', 'Extremely Effective', 'Effective', 'Neutral', 'No effect', 'Effective', 'Neutral']],
            ['site_blocker', 'Site Blocker', 'Website and app blockers', 'Common', 'Sustaining', false, 'A gate that shuts when you feel the pull.', 'Endless feeds and autoplay.', 'Problems that are not on a screen.',
                ['Neutral', 'No effect', 'No effect', 'Neutral', 'No effect', 'Effective', 'Effective', 'Neutral', 'No effect', 'No effect', 'No effect']],
            ['timer_sprint', 'Timer Sprint', 'Time boxing (Pomodoro-style)', 'Common', 'Sustaining', true, 'The clock is your coach.', 'Tasks that feel long and heavy.', 'A noisy, messy room.',
                ['Effective', 'Effective', 'Neutral', 'Effective', 'Neutral', 'Neutral', 'Neutral', 'Neutral', 'Neutral', 'No effect', 'Neutral']],
            ['urge_surfer', 'Urge Surfer', 'Urge surfing / mindfulness', 'Uncommon', 'Sustaining', false, 'Ride the wave, do not chase it.', 'Sudden tugs toward a glowing screen.', 'Far-off deadlines and an empty stomach.',
                ['Neutral', 'Neutral', 'Neutral', 'Effective', 'No effect', 'Effective', 'Effective', 'Effective', 'No effect', 'No effect', 'Neutral']],
            ['kind_reset', 'Kind Reset', 'Self-compassion after slipping', 'Uncommon', 'Recovering', false, 'Be gentle, then try again.', 'The voice that demands flawless work.', 'Wandering thoughts and clutter.',
                ['Neutral', 'Neutral', 'Effective', 'Effective', 'Neutral', 'Neutral', 'Neutral', 'No effect', 'No effect', 'No effect', 'Neutral']],
            ['good_enough_draft', 'Good Enough Draft', 'Good-enough target / rough draft', 'Common', 'Starting', true, 'Done beats perfect.', 'A fear of imperfect first tries.', 'Phones and screens.',
                ['Effective', 'Effective', 'Effective', 'Neutral', 'Neutral', 'No effect', 'No effect', 'No effect', 'Neutral', 'No effect', 'Neutral']],
            ['early_deadline', 'Early Deadline', 'Shorter deadlines and sub-deadlines', 'Uncommon', 'Starting', false, 'Move the finish line closer.', 'Tasks that feel far away.', 'Anxious minds that need no more pressure.',
                ['Effective', 'Effective', 'Not effective', 'Effective', 'Extremely Effective', 'Neutral', 'Neutral', 'Neutral', 'Neutral', 'No effect', 'Effective']],
            ['treat_jar', 'Treat Jar', 'Small rewards after the task', 'Common', 'Sustaining', false, 'Finish first, enjoy after.', 'Dull, dreary chores.', 'Clutter and noise.',
                ['Effective', 'Neutral', 'Neutral', 'Effective', 'Effective', 'Neutral', 'Effective', 'Neutral', 'Neutral', 'No effect', 'Neutral']],
            ['study_buddy', 'Study Buddy', 'Accountability / body doubling', 'Uncommon', 'Sustaining', false, 'Someone is watching, kindly.', 'Putting things off all alone.', 'A cluttered desk.',
                ['Effective', 'Neutral', 'Neutral', 'Effective', 'Effective', 'Effective', 'Effective', 'Neutral', 'Neutral', 'No effect', 'Neutral']],
            ['woop_compass', 'WOOP Compass', 'Mental contrasting plus planning', 'Rare', 'Starting', false, 'Dream, then plan for the dragon.', 'Distant goals and tempting detours.', 'A messy room.',
                ['Effective', 'Effective', 'Neutral', 'Effective', 'Effective', 'Effective', 'Effective', 'Neutral', 'Neutral', 'No effect', 'Neutral']],
            ['quiet_corner', 'Quiet Corner', 'Quiet, tidy workspace', 'Common', 'Sustaining', false, 'A calm place to work.', 'Noise, clutter, and the urge to tidy.', 'Fear of failing and giant tasks.',
                ['Neutral', 'No effect', 'No effect', 'No effect', 'No effect', 'Neutral', 'Neutral', 'Effective', 'Neutral', 'Extremely Effective', 'Neutral']],
            ['fuel_up', 'Fuel Up', 'Meet physical needs (eat, sleep, move)', 'Common', 'Recovering', false, 'Eat, rest, then begin.', 'A drained body and a drifting mind.', 'Fear and deadlines.',
                ['Neutral', 'Neutral', 'No effect', 'Neutral', 'No effect', 'No effect', 'Neutral', 'Effective', 'Extremely Effective', 'No effect', 'No effect']],
            ['parking_lot', 'Parking Lot', 'Write stray thoughts down', 'Common', 'Sustaining', true, 'Park the stray thought. It will wait.', 'A mind that jumps from idea to idea.', 'The dread of beginning.',
                ['No effect', 'Neutral', 'Neutral', 'Neutral', 'No effect', 'Neutral', 'Neutral', 'Effective', 'No effect', 'No effect', 'Effective']],
            ['thought_check', 'Thought Check', 'CBT-style reframing', 'Rare', 'Recovering', false, 'Is that thought really true?', 'Harsh inner voices and gloomy dread.', 'Phones and snacks.',
                ['Effective', 'Effective', 'Effective', 'Effective', 'Neutral', 'No effect', 'No effect', 'Neutral', 'No effect', 'No effect', 'Neutral']],
            ['sheer_willpower', 'Sheer Willpower', 'Willpower alone (control card)', 'Common', 'Starter', true, 'Just try harder. Really?', 'Rarely anything.', 'Nearly everything.',
                ['Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective', 'Not effective']],
        ];

        $causeIds = DB::table('causes')->orderBy('id')->pluck('id')->all();   // C1 .. C11 in order
        $order = 0;
        foreach ($cards as [$code, $name, $technique, $rarity, $branch, $starter, $flavor, $strong, $weak, $grades]) {
            $order++;
            DB::table('cards')->updateOrInsert(['code' => $code], [
                'name' => $name, 'technique' => $technique, 'rarity' => strtolower($rarity), 'branch' => $branch,
                'starter' => $starter, 'flavor' => $flavor, 'hint_strong' => $strong, 'hint_weak' => $weak,
                'icon' => 'card_' . $code . '.png', 'sort_order' => $order, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $cardId = DB::table('cards')->where('code', $code)->value('id');
            foreach ($grades as $i => $grade) {
                DB::table('card_effectiveness')->updateOrInsert(
                    ['card_id' => $cardId, 'cause_id' => $causeIds[$i]],
                    ['grade' => $grade, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
