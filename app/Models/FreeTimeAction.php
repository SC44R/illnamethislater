<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FreeTimeAction extends Model
{
    protected $guarded = [];

    protected $casts = ['result' => 'array'];
}
