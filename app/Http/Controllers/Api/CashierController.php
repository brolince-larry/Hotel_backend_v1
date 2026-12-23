<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    /**
     * Ensure user is a cashier
     */
    private function authorizeCashier()
    {
        $user = auth()->user();
        abort_if(
            $user->role !== 'cashier' || $user->sector !== 'POS',
            403,
            'Unauthorized action.'
        );
    }

    /**
     * POS-style quick view for mobile dashboard
     * Combines myOrders, pendingOrders, dailyOverview
     */
    public function dashboard()
    {
        $this->authorizeCashier();
        $userId = auth()->id();

        $today = today();

        // Fetch all orders assigned to cashier
        $orders = Order::with(['items', 'payment'])
            ->where('handled_by', $userId)
            ->latest()
            ->get();

        // Pending orders only
        $pendingOrders = $orders->where('status', 'pending');

        // Daily overview
        $overview = [
            'total_orders' => $orders->count(),
            'pending_orders' => $pendingOrders->count(),
            'processing_orders' => $orders->where('status', 'processing')->count(),
            'completed_orders' => $orders->where('status', 'completed')->count(),
            'cancelled_orders' => $orders->where('status', 'cancelled')->count(),
            'cash_collected' => $orders->where('payment_status', 'paid')->sum('total_price'),
            'pending_payments' => $orders->where('payment_status', 'pending')->sum('total_price'),
        ];

        return response()->json([
            'orders' => $orders,
            'pending_orders' => $pendingOrders,
            'overview' => $overview,
        ]);
    }

    /**
     * Mark order status
     * Undo option included within 10 seconds
     */
    public function updateOrderStatus(Request $request, Order $order)
    {
        $this->authorizeCashier();
        abort_if($order->handled_by !== auth()->id(), 403, 'Unauthorized action.');

        $request->validate([
            'status' => 'required|in:processing,completed,cancelled',
            'allow_undo' => 'sometimes|boolean',
        ]);

        $previousStatus = $order->status;

        // 2-minute rule: must wait 2 min before first action
        if ($order->created_at->diffInMinutes(now()) < 2) {
            return response()->json([
                'message' => 'Wait 2 minutes before processing the order'
            ], 403);
        }

        $order->update(['status' => $request->status]);

        // Store undo info in cache for 10 seconds
        if ($request->input('allow_undo', true)) {
            cache()->put("order_undo_{$order->id}", $previousStatus, now()->addSeconds(10));
        }

        // System notification for customer (in-app)
        $order->notifications()->create([
            'message' => "Your order status has been updated to {$request->status}.",
            'read' => false,
        ]);

        return response()->json([
            'order' => $order,
            'undo_window' => 10, // seconds
        ]);
    }

    /**
     * Undo last status change within 10 seconds
     */
    public function undoOrderStatus(Order $order)
    {
        $this->authorizeCashier();
        abort_if($order->handled_by !== auth()->id(), 403, 'Unauthorized action.');

        $previousStatus = cache()->pull("order_undo_{$order->id}");

        if (!$previousStatus) {
            return response()->json(['message' => 'Undo window expired or no action to undo'], 403);
        }

        $order->update(['status' => $previousStatus]);

        // Notify customer
        $order->notifications()->create([
            'message' => "Your order status has been reverted to {$previousStatus}.",
            'read' => false,
        ]);

        return response()->json([
            'order' => $order,
            'message' => 'Order status reverted successfully',
        ]);
    }

    /**
     * Confirm cash payment
     */
    public function confirmCashPayment(Order $order)
    {
        $this->authorizeCashier();
        abort_if($order->handled_by !== auth()->id(), 403, 'Unauthorized action.');
        abort_if($order->payment_status === 'paid', 400, 'Already paid');

        $payment = $order->payment()->firstOrCreate([], [
            'method' => 'cash',
            'amount' => $order->total_price,
        ]);

        $payment->update([
            'transaction_id' => 'CASH-' . time(),
            'paid_at' => now(),
        ]);

        $order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing',
        ]);

        // System notification
        $order->notifications()->create([
            'message' => "Cash payment confirmed. Receipt available in-app.",
            'read' => false,
        ]);

        return response()->json([
            'message' => 'Payment confirmed',
            'order' => $order,
        ]);
    }

    /**
     * Search orders by customer name or phone (today only)
     */
    public function searchCustomer(Request $request)
    {
        $this->authorizeCashier();
        $request->validate(['keyword' => 'required|string']);
        $keyword = $request->keyword;

        $orders = Order::where('handled_by', auth()->id())
            ->where(function ($q) use ($keyword) {
                $q->where('customer_name', 'like', "%$keyword%")
                    ->orWhere('customer_phone', 'like', "%$keyword%");
            })
            ->whereDate('created_at', today())
            ->get();

        return response()->json($orders);
    }

    /**
     * Revenue trend (last 7 days cash collected)
     */
    public function revenueTrend()
    {
        $this->authorizeCashier();

        $userId = auth()->id();
        $trend = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = today()->subDays($i);
            $amount = Order::where('handled_by', $userId)
                ->whereDate('created_at', $date)
                ->where('payment_status', 'paid')
                ->sum('total_price');

            $trend[] = [
                'date' => $date->format('Y-m-d'),
                'cash_collected' => $amount,
            ];
        }

        return response()->json($trend);
    }

    /**
     * Pending orders timer
     */
    public function pendingOrders()
    {
        $this->authorizeCashier();
        $orders = Order::where('handled_by', auth()->id())
            ->where('status', 'pending')
            ->with('items', 'payment')
            ->latest()
            ->get()
            ->map(function ($order) {
                $order->pending_minutes = $order->created_at->diffInMinutes(now());
                return $order;
            });

        return response()->json($orders);
    }

    /**
     * List all my orders
     */
    public function myOrders()
    {
        $this->authorizeCashier();
        $orders = Order::with('items', 'payment')
            ->where('handled_by', auth()->id())
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }
}
