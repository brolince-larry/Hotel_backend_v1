<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    /* ── Guard ─────────────────────────────────────────── */

    private function authorizeCashier(): void
    {
        $user = auth()->user();
        abort_if(
            $user->role !== 'cashier' || $user->sector !== 'POS',
            403,
            'Unauthorized: POS cashier access only.'
        );
    }

    /* ── Dashboard ─────────────────────────────────────── */

    /**
     * Combined POS snapshot: orders, pending, overview stats.
     */
    public function dashboard(): JsonResponse
    {
        $this->authorizeCashier();
        $userId = auth()->id();

        $orders = Order::with(['items.food', 'payment'])
//            ->where('handled_by', $userId)
            ->latest()
            ->get();

        $pending = $orders->where('status', 'pending')->values();

        $overview = [
            'total_orders'      => $orders->count(),
            'pending_orders'    => $pending->count(),
            'processing_orders' => $orders->where('status', 'processing')->count(),
            'completed_orders'  => $orders->where('status', 'completed')->count(),
            'cancelled_orders'  => $orders->where('status', 'cancelled')->count(),
            'cash_collected'    => $orders->where('payment_status', 'paid')->sum('total_price'),
            'pending_payments'  => $orders->where('payment_status', 'pending')->sum('total_price'),
        ];

        return response()->json([
            'orders'         => $orders,
            'pending_orders' => $pending,
            'overview'       => $overview,
        ]);
    }

    /* ── Orders ────────────────────────────────────────── */

    /**
     * Paginated list of cashier's own orders.
     * Supports filter: ?status=pending|processing|completed|cancelled|paid
     */
    public function myOrders(Request $request): JsonResponse
    {
        $this->authorizeCashier();

        $query = Order::with(['items.food', 'payment'])
//            ->where('handled_by', auth()->id())
            ->latest();

        if ($request->filled('status')) {
            // Allow filtering by payment_status=paid as a special case
            if ($request->status === 'paid') {
                $query->where('payment_status', 'paid');
            } else {
                $query->where('status', $request->status);
            }
        }

        return response()->json($query->paginate(20));
    }

    /**
     * Pending orders with elapsed time in minutes.
     */
    public function pendingOrders(): JsonResponse
    {
        $this->authorizeCashier();

        $orders = Order::with(['items.food', 'payment'])
//            ->where('handled_by', auth()->id())
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(function (Order $order) {
                $order->pending_minutes = (int) $order->created_at->diffInMinutes(now());
                $order->can_cancel      = $order->canBeCancelled();
                return $order;
            });

        return response()->json($orders);
    }

    /* ── Status management ─────────────────────────────── */

    /**
     * Update order status with 10-second undo window stored in cache.
     * Enforces 2-minute rule before first processing action.
     */
    public function updateOrderStatus(Request $request, Order $order): JsonResponse
    {
        $this->authorizeCashier();
//        abort_if($order->handled_by !== auth()->id(), 403, 'This order is not assigned to you.');

        $request->validate([
            'status'     => 'required|in:processing,completed,cancelled',
            'allow_undo' => 'sometimes|boolean',
        ]);

        if ($order->created_at->diffInMinutes(now()) < 2) {
            return response()->json([
                'message' => 'Wait 2 minutes before processing this order.',
            ], 403);
        }

        $previousStatus = $order->status;
        $order->update(['status' => $request->status]);

        if ($request->boolean('allow_undo', true)) {
            Cache::put("order_undo_{$order->id}", $previousStatus, now()->addSeconds(10));
        }

        $order->notifications()->create([
            'message' => "Your order status has been updated to {$request->status}.",
            'read'    => false,
        ]);

        return response()->json([
            'order'       => $order->fresh(),
            'undo_window' => 10,
            'message'     => "Order marked as {$request->status}.",
        ]);
    }

    /**
     * Revert last status change within the 10-second undo window.
     */
    public function undoOrderStatus(Order $order): JsonResponse
    {
        $this->authorizeCashier();
        abort_if($order->handled_by !== auth()->id(), 403, 'This order is not assigned to you.');

        $previousStatus = Cache::pull("order_undo_{$order->id}");

        if (! $previousStatus) {
            return response()->json([
                'message' => 'Undo window has expired or there is nothing to undo.',
            ], 403);
        }

        $order->update(['status' => $previousStatus]);

        $order->notifications()->create([
            'message' => "Your order status was reverted to {$previousStatus}.",
            'read'    => false,
        ]);

        return response()->json([
            'order'   => $order->fresh(),
            'message' => 'Order status reverted successfully.',
        ]);
    }

    /* ── Payment ───────────────────────────────────────── */

    /**
     * Confirm a cash payment.
     * Uses updateOrCreate to be idempotent (safe against double-clicks).
     */
    public function confirmCashPayment(Order $order): JsonResponse
    {
        $this->authorizeCashier();//        abort_if($order->handled_by !== auth()->id(), 403, 'This order is not assigned to you.');

//        abort_if($order->handled_by !== auth()->id(), 403, 'This order is not assigned to you.');
        abort_if($order->payment_status === 'paid', 400, 'This order has already been paid.');

        return DB::transaction(function () use ($order): JsonResponse {
            $order->payment()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'method'         => 'cash',
                    'amount'         => $order->total_price,
                    'transaction_id' => 'CASH-' . now()->timestamp,
                    'paid_at'        => now(),
                ]
            );

            $order->update([
                'payment_status' => 'paid',
                'paid_at'        => now(),
                'status'         => 'processing',
            ]);

            $order->notifications()->create([
                'message' => 'Cash payment of KSh ' . number_format($order->total_price) .
                    ' confirmed. Please visit the cashier to collect your receipt.',
                'read' => false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment confirmed successfully.',
                'order'   => $order->load('payment'),
            ]);
        });
    }

    /* ── Search ────────────────────────────────────────── */

    /**
     * Search today's orders by customer name, phone, or order number.
     */
    public function searchCustomer(Request $request): JsonResponse
    {
        $this->authorizeCashier();
        $request->validate(['q' => 'required|string|min:1']);

        $keyword = $request->q;

        $orders = Order::with(['items.food', 'payment'])
//            ->where('handled_by', auth()->id())
            ->whereDate('created_at', today())
            ->where(function ($q) use ($keyword) {
                $q->where('customer_name', 'like', "%{$keyword}%")
                    ->orWhere('customer_phone', 'like', "%{$keyword}%")
                    ->orWhere('order_number', 'like', "%{$keyword}%");
            })
            ->latest()
            ->get();

        return response()->json($orders);
    }


    /**
     * Last 7 days cash collected for this cashier.
     */
    public function revenueTrend(): JsonResponse
    {
        $this->authorizeCashier();
        $userId = auth()->id();

        $trend = collect(range(6, 0))->map(function (int $daysAgo) use ($userId) {
            $date   = today()->subDays($daysAgo);
            $amount = Order::
                whereDate('created_at', $date)
                ->where('payment_status', 'paid')
                ->sum('total_price');

            return ['date' => $date->format('Y-m-d'), 'cash_collected' => $amount];
        });

        return response()->json($trend);
    }

    /**
     * Print receipt for a paid order.
     */
    public function printReceipt(Order $order)
    {
        $this->authorizeCashier();

        if ($order->payment_status !== 'paid') {
            return response()->json(['message' => 'Cannot print receipt for unpaid order'], 403);
        }

        // Use the same receipt generation as OrderController
        $verificationUrl = \URL::temporarySignedRoute(
            'api.orders.verify',
            now()->addHours(4),
            ['order' => $order->order_number]
        );

        $qrcode = base64_encode(\QrCode::format('svg')->size(150)->errorCorrection('H')
            ->generate($verificationUrl));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.receipt', [
            'order' => $order->load(['items.food']),
            'qrcode' => $qrcode,
        ]);

        return $pdf->download("Savory-Receipt-{$order->order_number}.pdf");
    }
}
