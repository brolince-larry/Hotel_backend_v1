<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\CategoryKeyword;

class CategoryKeywordSeeder extends Seeder
{
    public function run()
    {
        // Clear existing keywords to avoid duplicates if re-running
        CategoryKeyword::truncate();

        $keywords = [
            // BREAKFAST (time_of_day: morning)
            ['keyword' => 'pancake', 'category' => 'Breakfast', 'weight' => 3],
            ['keyword' => 'omelette', 'category' => 'Breakfast', 'weight' => 3],
            ['keyword' => 'toast', 'category' => 'Breakfast'],
            ['keyword' => 'eggs', 'category' => 'Breakfast'],
            ['keyword' => 'cereal', 'category' => 'Breakfast'],
            ['keyword' => 'oatmeal', 'category' => 'Breakfast'],

            // FAST FOOD
            ['keyword' => 'burger', 'category' => 'Fast Food', 'weight' => 5],
            ['keyword' => 'cheeseburger', 'category' => 'Fast Food', 'weight' => 5],
            ['keyword' => 'fries', 'category' => 'Fast Food', 'weight' => 3],
            ['keyword' => 'chips', 'category' => 'Fast Food'],
            ['keyword' => 'hotdog', 'category' => 'Fast Food'],
            ['keyword' => 'pizza', 'category' => 'Fast Food', 'weight' => 4],
            ['keyword' => 'pepperoni', 'category' => 'Fast Food'],
            ['keyword' => 'nuggets', 'category' => 'Fast Food'],

            // TRADITIONAL (Replacing African Dishes)
            ['keyword' => 'ugali', 'category' => 'Traditional', 'weight' => 5],
            ['keyword' => 'nyama', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'choma', 'category' => 'Traditional', 'weight' => 5],
            ['keyword' => 'sukuma', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'chapati', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'githeri', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'matoke', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'pilau', 'category' => 'Traditional', 'weight' => 5],
            ['keyword' => 'biryani', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'mukimo', 'category' => 'Traditional', 'weight' => 4],
            ['keyword' => 'stew', 'category' => 'Traditional'],

            // DRINKS
            ['keyword' => 'juice', 'category' => 'Drinks', 'weight' => 3],
            ['keyword' => 'soda', 'category' => 'Drinks', 'weight' => 3],
            ['keyword' => 'cola', 'category' => 'Drinks'],
            ['keyword' => 'coke', 'category' => 'Drinks', 'weight' => 4],
            ['keyword' => 'fanta', 'category' => 'Drinks', 'weight' => 4],
            ['keyword' => 'sprite', 'category' => 'Drinks', 'weight' => 4],
            ['keyword' => 'water', 'category' => 'Drinks'],
            ['keyword' => 'milk', 'category' => 'Drinks'],
            ['keyword' => 'smoothie', 'category' => 'Drinks', 'weight' => 3],
            ['keyword' => 'shake', 'category' => 'Drinks'],

            // SEAFOOD
            ['keyword' => 'fish', 'category' => 'Seafood', 'weight' => 4],
            ['keyword' => 'tilapia', 'category' => 'Seafood', 'weight' => 5],
            ['keyword' => 'prawns', 'category' => 'Seafood', 'weight' => 4],
            ['keyword' => 'shrimp', 'category' => 'Seafood', 'weight' => 4],
            ['keyword' => 'calamari', 'category' => 'Seafood'],

            // DESSERTS
            ['keyword' => 'cake', 'category' => 'Desserts', 'weight' => 4],
            ['keyword' => 'ice cream', 'category' => 'Desserts', 'weight' => 5],
            ['keyword' => 'pudding', 'category' => 'Desserts'],
            ['keyword' => 'brownie', 'category' => 'Desserts'],
            ['keyword' => 'donut', 'category' => 'Desserts'],
            ['keyword' => 'muffin', 'category' => 'Desserts'],

            // STREET FOOD
            ['keyword' => 'shawarma', 'category' => 'Street Food', 'weight' => 4],
            ['keyword' => 'kebab', 'category' => 'Street Food', 'weight' => 4],
            ['keyword' => 'taco', 'category' => 'Street Food'],
            ['keyword' => 'samosa', 'category' => 'Street Food', 'weight' => 5],

            // VEGETARIAN
            ['keyword' => 'veggie', 'category' => 'Vegetarian', 'weight' => 4],
            ['keyword' => 'vegan', 'category' => 'Vegetarian', 'weight' => 4],
            ['keyword' => 'lentil', 'category' => 'Vegetarian'],
            ['keyword' => 'beans', 'category' => 'Vegetarian'],

            // SOUPS & SALADS
            ['keyword' => 'soup', 'category' => 'Soups', 'weight' => 4],
            ['keyword' => 'broth', 'category' => 'Soups'],
            ['keyword' => 'salad', 'category' => 'Salads', 'weight' => 4],
            ['keyword' => 'coleslaw', 'category' => 'Salads'],
            ['keyword' => 'lettuce', 'category' => 'Salads'],

            // BBQ / GRILLED
            ['keyword' => 'grilled', 'category' => 'Grilled Food', 'weight' => 3],
            ['keyword' => 'bbq', 'category' => 'Grilled Food', 'weight' => 4],
            ['keyword' => 'roast', 'category' => 'Grilled Food'],
        ];

        foreach ($keywords as $entry) {
            // Find category by name (matches CategorySeeder)
            $category = Category::where('name', $entry['category'])->first();

            if ($category) {
                CategoryKeyword::create([
                    'keyword' => $entry['keyword'],
                    'category_id' => $category->id,
                    'weight' => $entry['weight'] ?? 1
                ]);
            }
        }
    }
}
