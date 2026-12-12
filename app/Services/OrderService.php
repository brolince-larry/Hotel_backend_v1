<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Food;
use App\Models\FoodPopularityStat;
use App\Models\OrderItem;
use App\Events\OrderCreated;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private DeliveryService $deliveryService
    ) {}

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $phone = $data['customer_phone'];
            $orderType = $data['order_type'];

// Match existing pending order by phone AND type
            $order = Order::where('customer_phone', $phone)
                ->where('payment_status', 'pending')
                ->where('order_type', $orderType)
                ->latest()
                ->first();

            if (!$order) {
// Calculate delivery fee based on distance for deliveries
                $deliveryFee = 0;
                if ($orderType === 'delivery' && isset($data['latitude'], $data['longitude'])) {
                    $deliveryFee = $this->deliveryService->calculateOrderDeliveryFee(
                        $data['latitude'],
                        $data['longitude']
                    );
                }

                $order = Order::create([
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $phone,
                    'customer_email' => $data['customer_email'] ?? null,
                    'order_type' => $orderType,
                    'table_number' => $data['table_number'] ?? null,
                    'delivery_address' => $data['address'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'delivery_fee' => $deliveryFee,
                    'total_price' => $deliveryFee,
                ]);
            }

            foreach ($data['items'] as $item) {
                $food = Food::lockForUpdate()->findOrFail($item['food_id']);
                $qty = $item['quantity'];

                if ($food->stock_quantity < $qty) {
                    throw new \Exception("Insufficient stock for {$food->name}");
                }

// Incremental update if item already in cart
                OrderItem::updateOrCreate(
                    ['order_id' => $order->id, 'food_id' => $food->id],
                    [
                        'quantity' => DB::raw("quantity + $qty"),
                        'price' => $food->price
                    ]
                );

                $food->decrement('stock_quantity', $qty);

                FoodPopularityStat::updateOrCreate(
                    ['food_id' => $food->id, 'date' => now()->toDateString()],
                    ['quantity_sold' => DB::raw("quantity_sold + $qty")]
                );
            }

// Custom model method to sum items + delivery_fee
            $order->recalculateTotal();

            broadcast(new OrderCreated($order))->toOthers();

            return $order->fresh(['items.food']);
        });
    }
}
