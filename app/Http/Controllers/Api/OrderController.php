<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Food;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'table_number' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.food_id' => 'required|exists:foods,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();

        try {
            $order = Order::create([
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'table_number' => $request->table_number,
                'status' => 'pending',
                'payment_status' => 'pending',
                'total_price' => 0
            ]);

            $total = 0;

            foreach ($request->items as $item) {
                $food = Food::lockForUpdate()->findOrFail($item['food_id']);

                if ($food->stock_quantity < $item['quantity']) {
                    throw new \Exception("{$food->name} is out of stock");
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'food_id' => $food->id,
                    'quantity' => $item['quantity'],
                    'price' => $food->price
                ]);

                $total += ($food->price * $item['quantity']);
                $food->decrement('stock_quantity', $item['quantity']);
            }

            // Set final total
            $order->updateQuietly(['total_price' => $total]);

            DB::commit();

            $order->refresh();

            broadcast(new OrderCreated($order))->toOthers();


            return response()->json([
                'message' => 'Order placed successfully',
                'order_number' => $order->order_number,
                'order_id' => $order->id,], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            $stock = str_ends_with($e->getMessage(), 'is out of stock');
            return response()->json([
                'error' => 'Order failed',
                'message' => $stock ? $e->getMessage() : 'Could not place order',
            ], $stock ? 422 : 500);
        }
    }

    public function track($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->with('items.food')
            ->firstOrFail();

        return response()->json($order->only([
            'order_number', 'status', 'payment_status', 'total_price',
            'table_number', 'created_at',
        ]) + ['items' => $order->items]);
    }

    public function kitchen()
    {
        return Order::with('items.food')
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->orderBy('created_at')
            ->get();
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|in:pending,preparing,ready,completed,cancelled']);
        $order->update(['status' => $request->status]);
        return response()->json(['message' => 'Status updated', 'order' => $order]);
    }

    public function cancel(Request $request, $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        try {
            $order->cancel('customer');
            broadcast(new OrderCancelled($order))->toOthers();
            return response()->json(['message' => 'Order cancelled successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function markPaid(Order $order)
    {
        $order->update(['handled_by' => auth()->id()]);
        $order->markAsPaid();
        return response()->json(['message' => 'Payment received & order closed']);
    }

    public function statistics()
    {
        return response()->json([
            'total_orders' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'preparing' => Order::where('status', 'preparing')->count(),
            'completed' => Order::where('status', 'completed')->count(),
            'total_revenue' => Order::where('payment_status', 'paid')->sum('total_price'),
            'today_revenue' => Order::where('payment_status', 'paid')
                ->whereDate('created_at', today())
                ->sum('total_price'),
        ]);
    }

    public function salesTrend()
    {
        return DB::table('orders')
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue')
            ->where('payment_status', 'paid')
            ->groupBy('date')
            ->orderBy('date')
            ->limit(30)
            ->get();
    }
}
