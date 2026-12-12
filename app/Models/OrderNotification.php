<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderNotification extends Model
{
    protected $fillable = ['order_id', 'message', 'read'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
