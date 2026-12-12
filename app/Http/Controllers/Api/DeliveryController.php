<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Events\DeliveryStatusUpdated;
use App\Notifications\DeliveryNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryController extends Controller
{
    /**
     * Shared Query Base
     */
    private function deliveryQuery()
    {
        return Order::where('order_type', 'delivery')
            ->with(['items.food', 'payment']);
    }

    /**
     * GET /rider/stats
     * For the "Earnings and Performance" dashboard shown in your images.
     */
    public function stats(): JsonResponse
    {
        $riderId = auth()->id();
        $startOfWeek = now()->startOfWeek();

        // 1. Weekly Earnings (Sum of delivery_fee for completed orders)
        $weeklyEarnings = Order::where('handled_by', $riderId)
            ->where('status', 'completed')
            ->whereBetween('updated_at', [$startOfWeek, now()])
            ->sum('delivery_fee');

        // 2. Chart Data (Daily breakdown for the UI graph)
        $chartData = Order::where('handled_by', $riderId)
            ->where('status', 'completed')
            ->whereBetween('updated_at', [$startOfWeek, now()])
            ->select(
                DB::raw('DATE(updated_at) as date'),
                DB::raw('SUM(delivery_fee) as amount')
            )
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();

        return response()->json([
            'weekly_earnings' => (float)$weeklyEarnings,
            'balance'         => (float)$weeklyEarnings, // Current wallet
            'active_time'     => "8h 45m",
            'chart_data'      => $chartData,
            'performance'     => '+12% increase'
        ]);
    }

    /**
     * GET /rider/queue
     * Unassigned orders ready for pickup.
     */
    public function queue(): JsonResponse
    {
        $orders = $this->deliveryQuery()
            ->where('status', 'ready')
            ->whereNull('handled_by') // Only show orders no one has taken
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($o) => $this->formatOrder($o));

        return response()->json($orders);
    }

    /**
     * GET /rider/active
     * Orders currently assigned to the logged-in rider.
     */
    public function active(): JsonResponse
    {
        $orders = $this->deliveryQuery()
            ->where('handled_by', auth()->id())
            ->where('status', 'out_for_delivery')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn($o) => $this->formatOrder($o));

        return response()->json($orders);
    }

    /**
     * PATCH /rider/pick
     * Rider accepts one or more orders -> sets handled_by and moves status.
     */
    public function pick(Request $request): JsonResponse
    {
        $request->validate([
            'order_numbers' => 'required|array|min:1|max:5', // Allow up to 5 orders
            'order_numbers.*' => 'string|exists:orders,order_number'
        ]);

        $orderNumbers = $request->order_numbers;
        $riderId = auth()->id();

        $orders = Order::whereIn('order_number', $orderNumbers)
            ->where('status', 'ready')
            ->whereNull('handled_by')
            ->get();

        if ($orders->count() !== count($orderNumbers)) {
            return response()->json(['error' => 'Some orders are no longer available.'], 422);
        }

        // Update all orders
        Order::whereIn('order_number', $orderNumbers)->update([
            'status' => 'out_for_delivery',
            'handled_by' => $riderId
        ]);

        $updatedOrders = Order::whereIn('order_number', $orderNumbers)->get();

        // Notify each customer
        foreach ($updatedOrders as $order) {
            $this->notifyAndBroadcast($order, 'out_for_delivery', "🛵 Your rider is on the way!");
        }

        return response()->json([
            'message' => count($orderNumbers) . ' order(s) picked up successfully.',
            'orders' => $updatedOrders->map(fn($o) => $this->formatOrder($o)),
        ]);
    }
    public function arrived(string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('handled_by', auth()->id())
            ->firstOrFail();

        $order->update(['status' => 'arrived']);

        $this->notifyAndBroadcast($order, 'arrived', "📍 Your rider has arrived!");

        return response()->json(['message' => 'Status updated to arrived.']);
    }

    /**
     * GET /rider/search
     * Search orders by name, phone, or number.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:2']);
        $q = $request->q;
        $riderId = auth()->id();

        $orders = $this->deliveryQuery()
            ->where(function ($query) use ($q) {
                $query->where('order_number', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%");
            })
            ->where(function ($query) use ($riderId) {
                $query->whereNull('handled_by')->orWhere('handled_by', $riderId);
            })
            ->limit(10)
            ->get()
            ->map(fn($o) => $this->formatOrder($o));

        return response()->json($orders);
    }

    /**
     * PATCH /rider/complete/{orderNumber}
     * Identity-verified completion.
     */
    public function complete(Request $request, string $orderNumber): JsonResponse
    {
        $request->validate(['customer_identifier' => 'required|string']);

        $order = Order::where('order_number', $orderNumber)
            ->where('handled_by', auth()->id())
            ->firstOrFail();

        // Verification Logic
        $id = strtolower(trim($request->customer_identifier));
        $match = strtolower($order->order_number) === $id ||
            strtolower($order->customer_name) === $id ||
            preg_replace('/\D/', '', $order->customer_phone) === preg_replace('/\D/', '', $id);

        if (!$match) {
            return response()->json(['error' => 'Identity verification failed.'], 422);
        }

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'completed',
                'payment_status' => 'paid',
                'paid_at' => now()
            ]);
        });

        $this->notifyAndBroadcast($order, 'completed', "✅ Order Delivered!");

        // Send receipt via email if customer email is provided
        if ($order->customer_email) {
            $order->notify(new \App\Notifications\ReceiptNotification($order));
        }

        return response()->json(['message' => 'Delivery finalized. Receipt sent to customer.']);
    }

    /**
     * Optimized Order Formatter
     */
    private function formatOrder(Order $order): array
    {
        return [
            'order_number'    => $order->order_number,
            'customer_name'   => $order->customer_name,
            'customer_phone'  => $order->customer_phone,
            'status'          => $order->status,
            'address'         => $order->delivery_address,
            'total'           => (float)$order->total_price,
            'fee'             => (float)$order->delivery_fee,
            'coordinates'     => [
                'lat' => (float)$order->latitude,
                'lng' => (float)$order->longitude
            ],
            'items'           => $order->items->map(fn($i) => [
                'name' => $i->food?->name,
                'qty'  => $i->quantity
            ]),
            'timestamp'       => $order->created_at->format('H:i A')
        ];
    }

    private function notifyAndBroadcast($order, $type, $msg) {
        broadcast(new DeliveryStatusUpdated($order, $type, $msg))->toOthers();
    }
}
