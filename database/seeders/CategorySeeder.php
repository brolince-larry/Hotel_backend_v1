<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Breakfast', 'time_of_day' => 'morning'],
            ['name' => 'Lunch', 'time_of_day' => 'afternoon'],
            ['name' => 'Dinner', 'time_of_day' => 'evening'],
            ['name' => 'Fast Food', 'time_of_day' => 'all'],
            ['name' => 'Street Food', 'time_of_day' => 'all'],
            ['name' => 'Healthy Food', 'time_of_day' => 'all'],
            ['name' => 'Vegetarian', 'time_of_day' => 'all'],
            ['name' => 'Vegan', 'time_of_day' => 'all'],
            ['name' => 'Desserts', 'time_of_day' => 'all'],
            ['name' => 'Drinks', 'time_of_day' => 'all'],
            ['name' => 'Snacks', 'time_of_day' => 'all'],
            ['name' => 'Seafood', 'time_of_day' => 'all'],
            ['name' => 'BBQ', 'time_of_day' => 'all'],
            ['name' => 'Grilled Food', 'time_of_day' => 'all'],
            ['name' => 'Soups', 'time_of_day' => 'all'],
            ['name' => 'Salads', 'time_of_day' => 'all'],
            ['name' => 'Traditional', 'time_of_day' => 'all'],
        ];

        foreach ($categories as $category) {
            // updateOrCreate prevents slug-1, slug-2 duplicates
            // It searches by slug; if found, it updates. If not, it creates.
            Category::updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'time_of_day' => $category['time_of_day'],
                    'is_active' => true
                ]
            );
        }
    }
}
