<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryKeyword;
use App\Models\Food;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FoodCategorizationService
{

    /**
     * Main categorization method
     */
    public function categorize(Food $food)
    {
        $text = Str::lower($food->name . ' ' . $food->description);

        $category =
            $this->fullTextMatch($food)
            ?? $this->weightedKeywordMatch($text)
            ?? $this->fallbackCategory();

        if ($category && $food->category_id !== $category->id) {
            $food->update([
                'category_id' => $category->id
            ]);
        }
    }

    /**
     * 1️⃣ Fulltext database search
     */
    private function fullTextMatch(Food $food): ?Category
    {
        $text = mb_strtolower($food->name . ' ' . $food->description);

        return Category::all()->first(
            fn (Category $c) => $c->name !== '' && str_contains($text, mb_strtolower($c->name))
        );
    }

    /**
     * 2️⃣ Weighted keyword scoring system
     */
    private function weightedKeywordMatch(string $text): ?Category
    {
        $keywords = Cache::remember('category_keywords', 3600, function () {
            return CategoryKeyword::with('category')->get();
        });

        $scores = [];

        foreach ($keywords as $entry) {

            if (Str::contains($text, strtolower($entry->keyword))) {

                $categoryId = $entry->category_id;

                if (!isset($scores[$categoryId])) {
                    $scores[$categoryId] = 0;
                }

                // Increase score for matched keyword
                $scores[$categoryId] += $entry->weight ?? 1;
            }
        }

        if (empty($scores)) {
            return null;
        }

        // Pick category with highest score
        arsort($scores);

        $bestCategoryId = array_key_first($scores);

        return Category::find($bestCategoryId);
    }

    /**
     * 3️⃣ Fallback default category
     */
    private function fallbackCategory(): ?Category
    {
        return Category::where('name', 'Other')->first();
    }
}
