<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MinigameConfigSeeder extends Seeder
{
    public function run(): void
    {
        // Beat Click difficulty table. Widths are fractions of the track, speed is track-lengths per second.
        $beatClick = [
            1 => ['zoneWidth' => 0.20, 'perfectWidth' => 0.06,  'speed' => 0.8, 'shift' => false, 'drift' => 0.0,  'fakeZones' => 0],
            2 => ['zoneWidth' => 0.15, 'perfectWidth' => 0.045, 'speed' => 1.0, 'shift' => true,  'drift' => 0.0,  'fakeZones' => 0],
            3 => ['zoneWidth' => 0.10, 'perfectWidth' => 0.03,  'speed' => 1.2, 'shift' => true,  'drift' => 0.04, 'fakeZones' => 1],
        ];
        // Focus Tuner: window in degrees, falloff in degrees, wobble in degrees, hold time in ms, decoy peaks.
        $focusTuner = [
            1 => ['window' => 24, 'falloff' => 100, 'wobble' => 0.8, 'holdMs' => 1200, 'decoys' => 0],
            2 => ['window' => 16, 'falloff' => 90,  'wobble' => 1.6, 'holdMs' => 1500, 'decoys' => 1],
            3 => ['window' => 10, 'falloff' => 80,  'wobble' => 2.6, 'holdMs' => 1800, 'decoys' => 2],
        ];
        // Memory Match: flip-back delay in ms and how many cards start locked (need two clicks).
        $memoryMatch = [
            1 => ['flipBackMs' => 1000, 'locked' => 0],
            2 => ['flipBackMs' => 800,  'locked' => 0],
            3 => ['flipBackMs' => 600,  'locked' => 2],
        ];
        foreach (['beat_click' => $beatClick, 'focus_tuner' => $focusTuner, 'memory_match' => $memoryMatch] as $game => $table) {
            foreach ($table as $difficulty => $params) {
                DB::table('minigame_configs')->updateOrInsert(
                    ['minigame' => $game, 'difficulty' => $difficulty],
                    ['params' => json_encode($params), 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
