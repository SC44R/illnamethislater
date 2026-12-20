<?php

namespace App\Services;

use App\Models\BestiaryEntry;
use App\Models\Distraction;
use App\Models\User;
use App\Support\Balance;

/** The Distraction Bestiary: every distraction you meet is Seen, and the first one you beat is Beaten (with a real-life tip). */
class BestiaryService
{
    public function __construct(private ProgressionService $progression)
    {
    }

    /**
     * Called every time you react to a distraction. A first successful dismissal unlocks the entry and gives a little XP, once.
     * Returns ['first_beat' => bool, 'name', 'tip', 'xp'].
     */
    public function record(User $user, Distraction $d, bool $beaten): array
    {
        $entry = BestiaryEntry::firstOrCreate(['user_id' => $user->id, 'distraction_id' => $d->id]);
        $entry->increment('encounters');

        if ($beaten && !$entry->beaten) {
            $entry->update(['beaten' => true, 'first_beaten_at' => now()]);
            $xp = (int) Balance::get('bestiary.first_beat_xp', 5);
            $this->progression->award($user, $xp, 0);
            return ['first_beat' => true, 'name' => $d->name, 'tip' => $d->tip, 'xp' => $xp];
        }
        return ['first_beat' => false, 'name' => null, 'tip' => null, 'xp' => 0];
    }

    /** All distractions with their state. Name and tip are only sent once you have beaten it. */
    public function entries(User $user): array
    {
        $rows = BestiaryEntry::where('user_id', $user->id)->get()->keyBy('distraction_id');
        return Distraction::orderBy('id')->get()->map(function ($d) use ($rows) {
            $e = $rows->get($d->id);
            $status = !$e ? 'unknown' : ($e->beaten ? 'beaten' : 'seen');
            return [
                'id' => $d->id, 'status' => $status, 'icon' => $d->icon, 'encounters' => $e ? (int) $e->encounters : 0,
                'name' => $status === 'beaten' ? $d->name : null, 'tag' => $status === 'beaten' ? $d->tag : null,
                'tier' => $status === 'beaten' ? (int) $d->tier : null, 'tip' => $status === 'beaten' ? $d->tip : null,
            ];
        })->all();
    }
}
