<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGear extends Model
{
    protected $table = 'user_gear';

    protected $guarded = [];

    protected $casts = ['equipped' => 'boolean'];

    public function gear(): BelongsTo
    {
        return $this->belongsTo(GearItem::class, 'gear_id');
    }
}
