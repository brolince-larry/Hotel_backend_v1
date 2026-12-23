<?php

namespace App\Services;



use App\Models\Food;
use Illuminate\Support\Facades\Cache;

class RecommendationService
{
    public function forFood(Food $food, int $limit = 5)
    {
        return app(FoodSimilarityService::class)
            ->similar($food, $limit);
    }

    public function trending(int $limit = 6)
    {
        return Cache::remember(
            'recommend_trending',
            3600,
            fn() => Food::available()
                ->orderByDesc('weekly_popularity')
                ->limit($limit)
                ->get()
        );
    }

    public function popular(int $limit = 6)
    {
        return Food::available()
            ->orderByDesc('popularity_score')
            ->limit($limit)
            ->get();
    }

    public function upsell(int $limit = 4)
    {
        return Food::available()
            ->inRandomOrder()
            ->limit($limit)
            ->get();
    }
}
