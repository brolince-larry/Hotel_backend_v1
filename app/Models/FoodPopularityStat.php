<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;




class FoodPopularityStat extends Model
{
    use HasFactory;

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

