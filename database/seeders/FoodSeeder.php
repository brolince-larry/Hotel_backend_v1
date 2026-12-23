<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Food;
use Illuminate\Support\Str;

class FoodSeeder extends Seeder
{
    public function run(): void
    {
        $categoryFoods = [
            'Fast Food' => [
                ['name' => 'Burger', 'description' => 'Juicy beef burger with cheese and lettuce.'],
                ['name' => 'Fries', 'description' => 'Golden crispy French fries.'],
                ['name' => 'Chicken Nuggets', 'description' => 'Crispy bite-sized chicken pieces.'],
                ['name' => 'Hot Dog', 'description' => 'Grilled sausage in a soft bun.'],
                ['name' => 'Pizza Slice', 'description' => 'Cheesy pepperoni pizza slice.'],
                ['name' => 'Onion Rings', 'description' => 'Crispy deep-fried onion rings.'],
                ['name' => 'Mozzarella Sticks', 'description' => 'Fried cheesy mozzarella sticks.'],
                ['name' => 'Club Sandwich', 'description' => 'Triple-layer sandwich with ham and turkey.'],
                ['name' => 'Wrap', 'description' => 'Grilled chicken wrap with fresh veggies.'],
                ['name' => 'Chicken Wings', 'description' => 'Spicy buffalo chicken wings.'],
            ],
            'Drinks' => [
                ['name' => 'Coke', 'description' => 'Chilled Coca-Cola soda.'],
                ['name' => 'Pepsi', 'description' => 'Refreshing Pepsi drink.'],
                ['name' => 'Orange Juice', 'description' => 'Freshly squeezed orange juice.'],
                ['name' => 'Lemonade', 'description' => 'Sweet and tangy lemonade.'],
                ['name' => 'Iced Tea', 'description' => 'Cold brewed iced tea with lemon.'],
                ['name' => 'Smoothie', 'description' => 'Fruit smoothie with yogurt.'],
                ['name' => 'Coffee', 'description' => 'Hot brewed coffee.'],
                ['name' => 'Tea', 'description' => 'Steaming black tea.'],
                ['name' => 'Water', 'description' => 'Fresh bottled mineral water.'],
                ['name' => 'Energy Drink', 'description' => 'Boost your energy with caffeine.'],
            ],
            'Desserts' => [
                ['name' => 'Ice Cream', 'description' => 'Vanilla ice cream scoop.'],
                ['name' => 'Chocolate Cake', 'description' => 'Rich chocolate layered cake.'],
                ['name' => 'Cheesecake', 'description' => 'Creamy New York cheesecake.'],
                ['name' => 'Brownie', 'description' => 'Chocolate fudge brownie.'],
                ['name' => 'Cupcake', 'description' => 'Vanilla cupcake with frosting.'],
                ['name' => 'Donut', 'description' => 'Glazed sweet donut.'],
                ['name' => 'Macaron', 'description' => 'French almond macarons.'],
                ['name' => 'Pudding', 'description' => 'Smooth vanilla custard pudding.'],
                ['name' => 'Fruit Tart', 'description' => 'Tart with fresh seasonal fruits.'],
                ['name' => 'Muffin', 'description' => 'Blueberry muffin with sugar topping.'],
            ],
            'Traditional' => [
                ['name' => 'Ugali', 'description' => 'Classic maize meal staple.'],
                ['name' => 'Nyama Choma', 'description' => 'Grilled beef, perfect with ugali.'],
                ['name' => 'Sukuma Wiki', 'description' => 'Stir-fried kale leaves with onions.'],
                ['name' => 'Githeri', 'description' => 'Boiled maize and beans mix.'],
                ['name' => 'Chapati', 'description' => 'Soft flatbread served with stew.'],
                ['name' => 'Matoke', 'description' => 'Steamed green bananas with spices.'],
                ['name' => 'Mukimo', 'description' => 'Mashed potatoes with greens.'],
                ['name' => 'Fish Stew', 'description' => 'Fresh fish cooked in tomato sauce.'],
                ['name' => 'Pilau', 'description' => 'Spiced rice with meat.'],
                ['name' => 'Kachumbari', 'description' => 'Fresh tomato and onion salad.'],
            ],
            'Seafood' => [
                ['name' => 'Grilled Salmon', 'description' => 'Salmon fillet grilled with herbs.'],
                ['name' => 'Fried Tilapia', 'description' => 'Whole tilapia fried to perfection.'],
                ['name' => 'Shrimp Cocktail', 'description' => 'Juicy shrimp with cocktail sauce.'],
                ['name' => 'Calamari', 'description' => 'Fried squid rings.'],
                ['name' => 'Lobster Tail', 'description' => 'Butter-baked lobster tail.'],
                ['name' => 'Crab Cakes', 'description' => 'Pan-fried crab cakes.'],
                ['name' => 'Seafood Paella', 'description' => 'Rice with mixed seafood.'],
                ['name' => 'Grilled Prawns', 'description' => 'Prawns grilled with garlic butter.'],
                ['name' => 'Fish Curry', 'description' => 'Spicy coconut fish curry.'],
                ['name' => 'Clam Chowder', 'description' => 'Creamy clam soup.'],
            ],
            'Vegetarian' => [
                ['name' => 'Veggie Burger', 'description' => 'Grilled vegetable patty in bun.'],
                ['name' => 'Stuffed Peppers', 'description' => 'Peppers filled with rice and veggies.'],
                ['name' => 'Vegetable Stir Fry', 'description' => 'Mixed veggies sautéed in soy sauce.'],
                ['name' => 'Falafel', 'description' => 'Crispy chickpea balls.'],
                ['name' => 'Caprese Salad', 'description' => 'Tomatoes, mozzarella, and basil.'],
                ['name' => 'Pasta Primavera', 'description' => 'Pasta with fresh vegetables.'],
                ['name' => 'Veggie Wrap', 'description' => 'Wrap with grilled vegetables.'],
                ['name' => 'Spinach Quiche', 'description' => 'Savory pie with spinach and cheese.'],
                ['name' => 'Grilled Zucchini', 'description' => 'Seasoned zucchini slices grilled.'],
                ['name' => 'Mushroom Risotto', 'description' => 'Creamy risotto with mushrooms.'],
            ],
            'Snacks' => [
                ['name' => 'Popcorn', 'description' => 'Lightly salted popcorn.'],
                ['name' => 'Nachos', 'description' => 'Tortilla chips with cheese and salsa.'],
                ['name' => 'Pretzel', 'description' => 'Soft salted pretzel.'],
                ['name' => 'Trail Mix', 'description' => 'Mix of nuts and dried fruits.'],
                ['name' => 'Granola Bar', 'description' => 'Healthy granola snack bar.'],
                ['name' => 'Potato Chips', 'description' => 'Crispy thin potato chips.'],
                ['name' => 'Cheese Sticks', 'description' => 'Savory baked cheese sticks.'],
                ['name' => 'Fruit Cups', 'description' => 'Fresh seasonal fruits in a cup.'],
                ['name' => 'Veggie Chips', 'description' => 'Baked vegetable chips.'],
                ['name' => 'Rice Cakes', 'description' => 'Crispy puffed rice cakes.'],
            ],
            'Breakfast' => [
                ['name' => 'Pancakes', 'description' => 'Fluffy pancakes with syrup.'],
                ['name' => 'Omelette', 'description' => 'Egg omelette with vegetables.'],
                ['name' => 'French Toast', 'description' => 'Bread soaked in egg and fried.'],
                ['name' => 'Cereal Bowl', 'description' => 'Healthy cereal with milk.'],
                ['name' => 'Bagel with Cream Cheese', 'description' => 'Fresh bagel with cream cheese.'],
                ['name' => 'Scrambled Eggs', 'description' => 'Soft scrambled eggs.'],
                ['name' => 'Smoothie Bowl', 'description' => 'Fruit smoothie topped with granola.'],
                ['name' => 'Breakfast Burrito', 'description' => 'Eggs and veggies wrapped in tortilla.'],
                ['name' => 'Waffles', 'description' => 'Crispy waffles with honey.'],
                ['name' => 'Toast with Avocado', 'description' => 'Whole-grain toast with avocado spread.'],
            ],
            'Salads' => [
                ['name' => 'Caesar Salad', 'description' => 'Romaine lettuce with Caesar dressing.'],
                ['name' => 'Greek Salad', 'description' => 'Tomatoes, cucumber, olives, feta cheese.'],
                ['name' => 'Garden Salad', 'description' => 'Fresh garden vegetables.'],
                ['name' => 'Fruit Salad', 'description' => 'Mix of fresh seasonal fruits.'],
                ['name' => 'Cobb Salad', 'description' => 'Chicken, bacon, eggs, and veggies.'],
                ['name' => 'Quinoa Salad', 'description' => 'Healthy quinoa with vegetables.'],
                ['name' => 'Pasta Salad', 'description' => 'Cold pasta with fresh vegetables.'],
                ['name' => 'Caprese Salad', 'description' => 'Tomatoes, mozzarella, and basil.'],
                ['name' => 'Kale Salad', 'description' => 'Fresh kale with lemon dressing.'],
                ['name' => 'Bean Salad', 'description' => 'Mixed beans with herbs.'],
            ],
            'Soups' => [
                ['name' => 'Tomato Soup', 'description' => 'Creamy tomato soup with herbs.'],
                ['name' => 'Chicken Noodle Soup', 'description' => 'Chicken soup with noodles.'],
                ['name' => 'Mushroom Soup', 'description' => 'Creamy mushroom soup.'],
                ['name' => 'Vegetable Soup', 'description' => 'Healthy mix of vegetables.'],
                ['name' => 'Beef Stew', 'description' => 'Slow-cooked beef with vegetables.'],
                ['name' => 'Lentil Soup', 'description' => 'Spiced lentil soup.'],
                ['name' => 'Pumpkin Soup', 'description' => 'Creamy pumpkin soup.'],
                ['name' => 'Miso Soup', 'description' => 'Japanese miso soup with tofu.'],
                ['name' => 'Clam Chowder', 'description' => 'Creamy clam chowder soup.'],
                ['name' => 'Chicken Corn Soup', 'description' => 'Light chicken and corn soup.'],
            ],
        ];

        // Create categories and foods
        foreach ($categoryFoods as $categoryName => $foods) {
            $category = Category::updateOrCreate([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
            ]);

            foreach ($foods as $f) {
                $baseSlug = Str::slug($f['name']);
                $slug = $baseSlug;
                $count = 1;

                while (Food::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }

                Food::updateOrCreate([
                    'name' => $f['name'],
                    'slug' => $slug,
                    'price' => rand(50, 1000),
                    'stock_quantity' => rand(10, 200),
                    'category_id' => $category->id,
                    'description' => $f['description'],
                    'is_available' => true,
                ]);
            }
        }
    }
}
