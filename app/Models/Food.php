<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Food extends Model
{
    use HasFactory;
    protected $table = 'foods';

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'original_price',
        'discount_percentage',
        'price',
        'stock_quantity',
        'is_available',
        'popularity_score',
        'weekly_popularity',
        'description',
        'image_path'
    ];

    protected $appends = ['on_offer', 'discount_percentage'];

    public function getOnOfferAttribute()
    {
        return $this->original_price > $this->price;
    }

    public function getDiscountPercentageAttribute()
    {
        if ($this->original_price > $this->price && $this->original_price > 0) {
            $discount = (($this->original_price - $this->price) / $this->original_price) * 100;
            return round($discount);
        }
        return 0;
    }

    protected $casts = [
        'is_available' => 'boolean',
        'price' => 'decimal:2',
        'popularity_score' => 'decimal:2',
        'weekly_popularity' => 'decimal:2',
    ];

    /* ------------------ SCOPES ------------------ */

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    public function scopeLowStock($query, $limit = 5)
    {
        return $query->where('stock_quantity', '<', $limit);
    }

    /* ------------------ RELATIONSHIPS ------------------ */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)
            ->select('id','name');
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class)
            ->select('ingredients.id','name');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function popularityStats()
    {
        return $this->hasMany(FoodPopularityStat::class);
    }

    public function similarities()
    {
        return $this->hasMany(FoodSimilarity::class);
    }

}
