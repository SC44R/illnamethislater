<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 2 gear sets, 10 gear items and 8 den items (Section F12 and F17 of the design document). */
class GearSeeder extends Seeder
{
    public function run(): void
    {
        $sets = [
            ['library', 'Library set', ['calm' => 2], ['forgive' => 1]],      // 2 pieces: +2 Calm.  4 pieces: the first failed dismissal each task is forgiven
            ['sprint', 'Sprint set', ['drive' => 2], ['luck' => 1]],          // 2 pieces: +2 Drive. 4 pieces: +1 on the Fate Roll
        ];
        foreach ($sets as [$code, $name, $b2, $b4]) {
            DB::table('gear_sets')->updateOrInsert(['code' => $code], [
                'name' => $name, 'bonus2' => json_encode($b2), 'bonus4' => json_encode($b4), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $setId = DB::table('gear_sets')->pluck('id', 'code');

        // code, name, slot, rarity, set, [willpower, focus, calm, drive, luck, window_ms], effect, description
        $gear = [
            ['sticky_note_pad', 'Sticky Note Pad', 'desk', 'common', null, [0, 0, 1, 0, 0, 0], 'tool_sticky', '+1 Calm'],
            ['reading_lamp', 'Reading Lamp', 'desk', 'uncommon', 'library', [0, 2, 1, 0, 0, 0], null, '+2 Focus, +1 Calm'],
            ['highlighter', 'Highlighter', 'desk', 'uncommon', null, [1, 0, 0, 0, 0, 0], 'tool_highlighter', '+1 Willpower'],
            ['eraser', 'Eraser', 'desk', 'rare', null, [2, 0, 0, 0, 1, 0], 'tool_eraser', '+2 Willpower, +1 roll. Tool: undo your last Focus loss once per task'],
            ['quiet_headphones', 'Quiet Headphones', 'headphones', 'uncommon', 'library', [0, 0, 2, 0, 0, 0], 'space_damage_1', '+2 Calm. Noise and clutter distractions hurt 1 less'],
            ['tempo_headphones', 'Tempo Headphones', 'headphones', 'uncommon', 'sprint', [0, 0, 0, 2, 0, 0], null, '+2 Drive'],
            ['canvas_satchel', 'Canvas Satchel', 'bag', 'uncommon', 'library', [1, 0, 1, 0, 0, 0], null, '+1 Willpower, +1 Calm'],
            ['planner', 'Planner', 'bag', 'rare', null, [0, 0, 0, 1, 1, 0], 'tool_planner', '+1 Drive, +1 roll. Tool: shows the next distraction'],
            ['silent_watch', 'Silent Watch', 'watch', 'rare', 'library', [0, 0, 0, 0, 1, 1000], null, '+1 second to dismiss distractions, +1 roll'],
            ['stopwatch', 'Stopwatch', 'watch', 'uncommon', 'sprint', [1, 0, 0, 1, 0, 0], null, '+1 Willpower, +1 Drive'],
        ];
        $order = 0;
        foreach ($gear as [$code, $name, $slot, $rarity, $set, $s, $effect, $desc]) {
            DB::table('gear_items')->updateOrInsert(['code' => $code], [
                'name' => $name, 'slot' => $slot, 'rarity' => $rarity, 'set_id' => $set ? $setId[$set] : null,
                'willpower' => $s[0], 'focus' => $s[1], 'calm' => $s[2], 'drive' => $s[3], 'luck' => $s[4], 'window_ms' => $s[5],
                'effect_code' => $effect, 'description' => $desc, 'icon' => 'gear_' . $code . '.png', 'sort_order' => ++$order,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $den = [
            ['tidy_desk', 'Tidy Desk', 'uncommon', 'Backlog penalty -1'], ['comfy_chair', 'Comfy Chair', 'uncommon', '+5 Focus on the first task after free time'],
            ['lamp', 'Lamp', 'common', '+5 Focus'], ['plant', 'Plant', 'common', '+1 Calm'], ['bookshelf', 'Bookshelf', 'rare', '+10% XP'],
            ['motivation_poster', 'Motivation Poster', 'common', '+1 Willpower'], ['whiteboard', 'Whiteboard', 'rare', 'Planner effect for free'],
            ['rug', 'Rug', 'common', 'Just for looks'],
        ];
        foreach ($den as [$code, $name, $rarity, $desc]) {
            DB::table('den_items')->updateOrInsert(['code' => $code], [
                'name' => $name, 'rarity' => $rarity, 'description' => $desc, 'icon' => 'den_' . $code . '.png',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
