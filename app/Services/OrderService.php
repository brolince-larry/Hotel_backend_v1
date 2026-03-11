<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Food;
use App\Models\FoodPopularityStat;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function create(array $items, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($items, $userId) {

            $phone = request('customer_phone');
            $table = request('table_number');

            // ✅ CHECK existing unpaid order
            $order = Order::where('customer_phone', $phone)
                ->where('table_number', $table)
                ->where('payment_status', 'pending')
                ->first();

            // ✅ If none exists → create new
            if (!$order) {
                $order = Order::create([
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'customer_name' => request('customer_name'),
                    'customer_phone' => $phone,
                    'table_number' => $table,
                ]);
            }

            $total = 0;

            foreach ($items as $item) {
                $foodId = $item['food_id'];
                $qty = $item['quantity'] ?? 0;

                $food = Food::lockForUpdate()->findOrFail($foodId);

                if ($food->stock_quantity < $qty) {
                    throw new \Exception("Insufficient stock for {$food->name}");
                }

                $subtotal = $food->price * $qty;
                $total += $subtotal;

                // ✅ If item exists → increase qty
                $existingItem = $order->items()
                    ->where('food_id', $food->id)
                    ->first();

                if ($existingItem) {
                    $existingItem->increment('quantity', $qty);
                } else {
                    $order->items()->create([
                        'food_id' => $food->id,
                        'quantity' => $qty,
                        'price' => $food->price
                    ]);
                }

                $food->decrement('stock_quantity', $qty);

                FoodPopularityStat::updateOrCreate(
                    ['food_id' => $food->id, 'date' => now()->toDateString()],
                    ['quantity_sold' => DB::raw('quantity_sold + ' . $qty)]
                );
            }

            // ✅ ADD to existing total instead of replacing
            $order->increment('total_price', $total);

            return $order->fresh();
        });
    }
}
