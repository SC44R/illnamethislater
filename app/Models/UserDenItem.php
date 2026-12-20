<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDenItem extends Model
{
    protected $guarded = [];

    public function den(): BelongsTo
    {
        return $this->belongsTo(DenItem::class, 'den_item_id');
    }
}
