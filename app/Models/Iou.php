<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Iou extends Model
{
    protected $guarded = [];

    protected $casts = ['cleared_at' => 'datetime'];
}
