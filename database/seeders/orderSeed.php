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

        if($foods->count() === 0){
            $this->command->info('No foods found. Please seed foods first.');
            return;
        }

        // Create 20 sample orders
        for ($i = 1; $i <= 20; $i++) {

            $order = Order::create([
                'customer_name' => "Customer $i",
                'customer_phone'=> '07' . rand(10000000, 99999999),
                'table_number'  => 'T' . rand(1,10),
                'status'        => ['pending','processing','delivered', 'cancelled'][rand(0,2)],
                'payment_status'=> ['paid','pending','failed'][rand(0,1)],
                'total_price'   => 0
            ]);

            $selectedFoods = $foods->random(rand(1,3));

            foreach($selectedFoods as $food){
                $quantity = rand(1,5);

                OrderItem::create([
                    'order_id' => $order->id,
                    'food_id'  => $food->id,
                    'quantity' => $quantity,
                    'price'    => $food->price
                ]);

                // Decrement stock
                $food->decrement('stock_quantity', $quantity);
            }

            $order->totalPrice();
        }
    }
}
