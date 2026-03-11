<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

namespace App\Models;


class FoodPopularityStat extends Model
{
    protected $fillable = [
        'food_id',
        'date',
        'orders_count',
        'quantity_sold'
    ];

    public function food()
    {
        return $this->belongsTo(Food::class);
    }
}

