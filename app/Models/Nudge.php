<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nudge extends Model
{
    protected $guarded = [];

    protected $casts = ['game_date' => 'date'];
}
