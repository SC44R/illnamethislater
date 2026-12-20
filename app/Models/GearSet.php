<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GearSet extends Model
{
    protected $guarded = [];

    protected $casts = ['bonus2' => 'array', 'bonus4' => 'array'];
}
