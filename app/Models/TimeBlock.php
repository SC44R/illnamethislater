<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeBlock extends Model
{
    protected $guarded = [];

    protected $casts = ['used' => 'boolean'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DayPlan::class, 'day_plan_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Is the block just before this one (same day) free time? */
    public function dayPlanHasFreeBefore(): bool
    {
        return self::where('day_plan_id', $this->day_plan_id)->where('block_index', $this->block_index - 1)->where('kind', 'free')->exists();
    }
}
