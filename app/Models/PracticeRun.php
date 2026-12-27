<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PracticeRun extends Model
{
    protected $guarded = [];

    protected $casts = ['game_date' => 'date', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
}
