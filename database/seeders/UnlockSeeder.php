<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** What each level unlocks (Section 3.3.10 of the design document). Hand slots work now, the rest arrive in later sprints. */
class UnlockSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [1, 'hand_slots', '3'], [1, 'area', 'library'], [1, 'area', 'workshop'],
            [2, 'area', 'club_room'],
            [3, 'gear_slot', 'bag'], [3, 'den_slot', '5'], [3, 'area', 'cafe'],
            [4, 'hand_slots', '4'],
            [5, 'gear_slot', 'watch'], [5, 'den_slot', '6'], [5, 'area', 'park'],
            [7, 'den_slot', '7'],
            [8, 'hand_slots', '5'],
            [9, 'den_slot', '8'],
        ];
        foreach ($rows as [$level, $type, $value]) {
            DB::table('unlocks')->updateOrInsert(
                ['level' => $level, 'unlock_type' => $type, 'value' => $value],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
