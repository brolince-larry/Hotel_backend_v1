<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name'  => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email|max:100',
            'order_type'     => 'required|in:dine_in,delivery',
            'table_number'   => 'required_if:order_type,dine_in|nullable|string',
            'address'        => 'required_if:order_type,delivery|nullable|string',
            'latitude'       => 'required_if:order_type,delivery|numeric',
            'longitude'      => 'required_if:order_type,delivery|numeric',
            'items'          => 'required|array|min:1',
            'items.*.food_id'=> 'required|exists:foods,id',
            'items.*.quantity'=> 'required|integer|min:1',
        ]);

        try {
            // Logic handled in service
            $order = $this->orderService->create($validated);

            return response()->json([
                'message' => 'Order placed successfully.',
                'order'   => $order->only(['id', 'order_number', 'total_price', 'delivery_fee', 'status'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Rider View: Get all orders ready for transport
     */
    public function deliveryQueue(): JsonResponse
    {
        $orders = Order::where('order_type', 'delivery')
            ->whereIn('status', ['ready', 'out_for_delivery'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($orders);
    }

    /**
     * Specific coordinates for Mapbox navigation
     */
    public function getOrderLocation($orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)
            ->select('order_number', 'customer_name', 'latitude', 'longitude', 'delivery_address')
            ->firstOrFail();

        return response()->json($order);
    }
    /**
     * Track a single order with all items (public — no auth required).
     */
    public function track(string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items.food', 'payment'])
            ->firstOrFail();

        return response()->json($order);
    }

    /**
     * Check lightweight status for polling (payment & order status only).
     */
    public function checkStatus(string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)
            ->firstOrFail();

        return response()->json([
            'order_number'   => $order->order_number,
            'status'         => $order->status,
            'payment_status' => $order->payment_status,
            'can_cancel'     => $order->canBeCancelled(),
        ]);
    }

    /**
     * Customer cancels their order within the 2-minute window.
     */
    public function cancel(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        try {
            $order->cancel('customer');
            broadcast(new OrderCancelled($order))->toOthers();

            return response()->json(['message' => 'Order cancelled successfully.']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    /**
     * Kitchen view — active orders only.
     */
    public function kitchen(): JsonResponse
    {
        $orders = Order::with('items.food')
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->orderBy('created_at')
            ->get();

        return response()->json($orders);
    }

    /**
     * Admin: update order status (kitchen/admin use).
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,preparing,ready,completed,cancelled',
        ]);

        $order->update(['status' => $request->status]);

        return response()->json(['message' => 'Status updated.', 'order' => $order]);
    }

    /**
     * Admin: mark order as paid.
     */
    public function markPaid(Order $order): JsonResponse
    {
        $order->update(['handled_by' => auth()->id()]);
        $order->markAsPaid();

        return response()->json(['message' => 'Payment received & order closed.']);
    }

    /**
     * Admin: overall statistics.
     */
    public function statistics(): JsonResponse
    {
        return response()->json([
            'total_orders'  => Order::count(),
            'pending'       => Order::where('status', 'pending')->count(),
            'preparing'     => Order::where('status', 'preparing')->count(),
            'completed'     => Order::where('status', 'completed')->count(),
            'total_revenue' => Order::where('payment_status', 'paid')->sum('total_price'),
            'today_revenue' => Order::where('payment_status', 'paid')
                ->whereDate('created_at', today())
                ->sum('total_price'),
        ]);
    }

    /**
     * Admin: 30-day sales trend.
     */
    public function salesTrend(): JsonResponse
    {
        $trend = DB::table('orders')
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as revenue')
            ->where('payment_status', 'paid')
            ->groupBy('date')
            ->orderBy('date')
            ->limit(30)
            ->get();

        return response()->json($trend);
    }

    public function  DownloadReceipt($orderNumber)
    {
        $order  = Order::where('order_number', $orderNumber)
            ->with(['items.food'])
            ->firstOrFail();
        if($order->payment_status !== 'paid') {
            abort(403, 'Cannot generate receipt for unpaid orders.');
        }
        //generating a secure signed verification url
        $verificationUrl= URL::temporarySignedRoute(
            'api.orders.verify',
            now()->addHours(4),
            ['order'=>$order->order_number]
        );
        //qrcode as base 64 to embed in pdf
        $qrcode =base64_encode(QrCode::format('svg')->size(150)->errorCorrection('H')
            ->generate($verificationUrl));
        //generate pdf using blade view
        $pdf =Pdf::loadView('pdfs.receipt',[
            'order' => $order,
            'qrcode' => $qrcode,
        ]);
        return $pdf->download("Savory-Receipt-{$order->order_number}.pdf");
    }

    //endpoint hit by the security scanner
    public function verifyReceipt(Request $request, $orderNumber): JsonResponse
    {
        $order= Order::where('order_number', $orderNumber)
            ->firstOrFail();
        return response()->json([
            'status'=>'authentic',
            'data'=>[
                'order_no'=>$order->order_number,
                'customer'=>$order->customer_name,
                'amount'=>$order->total_price,
                'payment'=>$order->payment_status,
                'verified_at'=>now()->toDateTimeString(),
            ]
        ]);
    }
}
