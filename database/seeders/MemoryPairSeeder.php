<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Built-in Memory Match pairs (short texts so they fit on a card). Players can add their own in the dresser. */
class MemoryPairSeeder extends Seeder
{
    public function run(): void
    {
        $pairs = [
            ['maths', '7 x 8', '56'], ['maths', '9 x 6', '54'], ['maths', '12 x 12', '144'], ['maths', 'Square root of 81', '9'],
            ['maths', '15% of 200', '30'], ['maths', '2 to the power 5', '32'],
            ['computing', 'HTTP 404', 'Not found'], ['computing', 'HTML', 'Page structure'], ['computing', 'CSS', 'Page style'],
            ['computing', 'SQL', 'Database language'], ['computing', 'Git', 'Version control'], ['computing', 'MVC', 'Model View Controller'],
            ['computing', 'SRS', 'Requirements document'], ['computing', 'Sprint', 'One week of work'],
            ['vocabulary', 'Ephemeral', 'Short-lived'], ['vocabulary', 'Ubiquitous', 'Found everywhere'], ['vocabulary', 'Diligent', 'Hard-working'],
            ['vocabulary', 'Procrastinate', 'Delay on purpose'],
            ['science', 'H2O', 'Water'], ['science', 'NaCl', 'Table salt'], ['science', 'Mitochondria', 'Power of the cell'],
            ['science', 'Photosynthesis', 'Plants make food'], ['science', 'Gravity', 'Pulls things down'],
            ['general', 'Capital of France', 'Paris'], ['general', 'Capital of Japan', 'Tokyo'],
        ];
        foreach ($pairs as [$theme, $a, $b]) {
            DB::table('memory_pairs')->updateOrInsert(
                ['theme' => $theme, 'text_a' => $a, 'text_b' => $b, 'owner_id' => null],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
