<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodSimilarity extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'food_id',
        'similar_food_id',
        'similar_score',
    ];
    public function food(){
        return $this->belongsTo(Food::class);
    }
}
