<?php

namespace App\Services;

use App\Models\Food;
use App\Models\FoodSimilarity;
use Illuminate\Support\Facades\Cache;

class FoodSimilarityService
{
    public function similar(Food $food, int $limit = 5)
    {
        return Cache::remember(
            "food_similarity_{$food->id}",
            18000,
            fn() => $this->compute($food, $limit)
        );
    }

    private function compute(Food $food, int $limit)
    {
        $ingredientIds = $food->ingredients()->pluck('ingredients.id');

        if ($ingredientIds->isEmpty()) {
            return collect();
        }

        return Food::query()
            ->where('id', '!=', $food->id)
            ->whereHas('ingredients', function ($q) use ($ingredientIds) {
                $q->whereIn('ingredients.id', $ingredientIds);
            })
            ->withCount(['ingredients as shared_count' => function ($q) use ($ingredientIds) {
                $q->whereIn('ingredients.id', $ingredientIds);
            }])
            ->orderByDesc('shared_count')
            ->orderByDesc('popularity_score')
            ->limit($limit)
            ->get();
    }
}
