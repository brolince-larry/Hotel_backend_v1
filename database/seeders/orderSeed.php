<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Food;

class orderSeed extends Seeder
{
    public function run(): void
    {
        $foods = Food::all();

        if ($foods->count() === 0) {
            $this->command->info('No foods found. Please seed foods first.');
            return;
        }

        // Sample coordinates around a specific area (e.g., Nairobi for testing)
        $locations = [
            ['address' => '123 Ngong Road', 'lat' => -1.3005, 'lng' => 36.7820],
            ['address' => 'Westlands Mall', 'lat' => -1.2635, 'lng' => 36.8045],
            ['address' => 'Kenyatta Avenue', 'lat' => -1.2841, 'lng' => 36.8220],
            ['address' => 'Upperhill Area', 'lat' => -1.2985, 'lng' => 36.8140],
            ['address' => 'Kilimani Court', 'lat' => -1.2910, 'lng' => 36.7845],
        ];

        for ($i = 1; $i <= 30; $i++) {
            $isDelivery = rand(0, 1); // 50/50 chance for delivery or dine-in
            $location = $locations[array_rand($locations)];

            $order = Order::create([
                'customer_name'    => "Customer $i",
                'customer_phone'   => '07' . rand(10000000, 99999999),
                'order_type'       => $isDelivery ? 'delivery' : 'dine_in',
                // Logic: Only add table number if it's dine-in
                'table_number'     => !$isDelivery ? 'T' . rand(1, 15) : null,
                // Logic: Only add address and Mapbox data if it's delivery
                'delivery_address' => $isDelivery ? $location['address'] : null,
                'latitude'         => $isDelivery ? $location['lat'] : null,
                'longitude'        => $isDelivery ? $location['lng'] : null,
                'delivery_fee'     => $isDelivery ? 50.00 : 0.00, // Fixed Transport Tax
                'status'           => $isDelivery
                    ? ['pending', 'processing', 'ready', 'out_for_delivery', 'completed'][rand(0, 4)]
                    : ['pending', 'processing', 'ready', 'completed'][rand(0, 3)],
                'payment_status'   => ['paid', 'pending', 'failed'][rand(0, 1)],
                'total_price'      => 0 // Handled by recalculateTotal
            ]);

            // Randomly pick 1 to 4 items per order
            $selectedFoods = $foods->random(rand(1, 4));

            foreach ($selectedFoods as $food) {
                $quantity = rand(1, 3);

                OrderItem::create([
                    'order_id' => $order->id,
                    'food_id'  => $food->id,
                    'quantity' => $quantity,
                    'price'    => $food->price
                ]);

                // Adjust stock
                $food->decrement('stock_quantity', $quantity);
            }

            // This ensures total_price = (items * price) + delivery_fee
            $order->recalculateTotal();
        }

        $this->command->info('30 Orders (Mixed Dine-in & Delivery) seeded successfully.');
    }
}
