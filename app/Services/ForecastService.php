<?php

namespace App\Services;

use App\Models\BestiaryEntry;
use App\Models\User;
use App\Support\Balance;

/** Tomorrow's likely distractions, worked out from the same weights the scheduler uses. */
class ForecastService
{
    public function __construct(private DistractionScheduler $scheduler)
    {
    }

    /** The chance of each distraction, averaged over the four blocks of a day, most likely first. */
    public function chances(User $user): array
    {
        $pool = $this->scheduler->pool($user);
        $chances = array_fill(0, $pool->count(), 0.0);
        foreach ([1, 2, 3, 4] as $block) {
            $weights = $this->scheduler->weights($user, $pool, $block);
            $total = array_sum($weights);
            foreach ($weights as $i => $w) {
                $chances[$i] += $w / $total / 4;
            }
        }
        return $pool->values()->map(fn ($d, $i) => ['distraction' => $d, 'chance' => $chances[$i]])
            ->sortByDesc('chance')->values()->all();
    }

    /** For the planner. Names stay hidden until the distraction is beaten, like in the Bestiary. */
    public function state(User $user): array
    {
        $beaten = BestiaryEntry::where('user_id', $user->id)->where('beaten', true)->pluck('distraction_id')->all();

        return array_map(fn ($r) => [
            'tag' => $r['distraction']->tag,
            'icon' => $r['distraction']->icon,
            'name' => in_array($r['distraction']->id, $beaten, true) ? $r['distraction']->name : null,
            'percent' => (int) round($r['chance'] * 100),
        ], array_slice($this->chances($user), 0, (int) Balance::get('forecast.top', 3)));
    }
}
