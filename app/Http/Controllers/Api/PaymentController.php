<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MpesaService;
use App\Services\PaypalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function pay(Request $request, Order $order, MpesaService $mpesa, PaypalService $paypal)
    {
        $request->validate([
            'method' => 'required|in:cash,paypal,mpesa',
            'phone' => 'required_if:method,mpesa',
        ]);

        $payment = Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'method' => $request->input('method'),
                'amount' => $order->total_price,
                'status' => 'pending'
            ]
        );

        $method = strtolower($request->input('method'));

        try {
            switch ($method) {
                case 'mpesa':
                    $phone = $this->formatPhone($request->input('phone'));
                    $response = $mpesa->stkPush($phone, $order->total_price, $order->order_number);

                    return response()->json([
                        'status' => 'stk_sent',
                        'order_number' => $order->order_number,
                        'checkout_id' => $response['CheckoutRequestID'] ?? null
                    ]);

                case 'paypal':
                    $usd = $this->convertToUSD($order->total_price);
                    $response = $paypal->createOrder($usd, $order->order_number);

                    $payment->update([
                        'meta_data' => array_merge((array)$payment->meta_data, [
                            'paypal_order_id' => $response['paypal_order_id']
                        ])
                    ]);

                    return response()->json(['status' => 'redirect', 'data' => $response]);

                case 'cash':
                    return response()->json([
                        'status' => 'pending',
                        'order_number' => $order->order_number,
                        'message' => 'Proceed to the counter for payment'
                    ]);

                default:
                    return response()->json(['error' => 'Invalid Method'], 400);
            }
        } catch (\Exception $e) {
            Log::error("Payment error for Order #{$order->order_number}: " . $e->getMessage());
            return response()->json(['error' => 'Payment processing failed'], 500);
        }
    }

    public function confirmCash(Order $order)
    {
        DB::transaction(function () use ($order) {
            $payment = $order->payment()->firstOrCreate(
                [],
                [
                    'amount' => $order->total_price,
                    'method' => 'cash',
                    'order_id' => $order->id
                ]
            );

            $payment->update([
                'transaction_id' => 'CASH-' . strtoupper(Str::random(8)),
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
                'paid_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Payment has been confirmed']);
    }

    public function mpesaCallback(Request $request)
    {
        $payload = $request->all();
        $resultCode = $payload['Body']['stkCallback']['ResultCode'] ?? 1;

        if ($resultCode == 0) {
            $checkoutId = $payload['Body']['stkCallback']['CheckoutRequestID'];
            $metadata = $payload['Body']['stkCallback']['CallbackMetadata']['Item'];

            $amount = collect($metadata)->where('Name', 'Amount')->first()['Value'];
            $receipt = collect($metadata)->where('Name', 'MpesaReceiptNumber')->first()['Value'];

            $payment = Payment::where('transaction_id', $checkoutId)
                ->orWhereHas('order', function($q) use ($checkoutId) {
                    $q->where('order_number', $checkoutId);
                })->first();

            if ($payment) {
                DB::transaction(function () use ($payment, $receipt, $payload) {
                    $payment->update([
                        'transaction_id' => $receipt,
                        'status' => 'paid',
                        'meta_data' => $payload,
                        'paid_at' => now()
                    ]);

                    $payment->order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'paid_at' => now()
                    ]);
                });
            }
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }

    public function paypalSuccess(Request $request, PaypalService $paypal)
    {
        $paypalOrderId = $request->query('token');

        try {
            $result = $paypal->captureOrder($paypalOrderId);

            if (($result['status'] ?? '') === 'COMPLETED') {
                $payment = Payment::where('meta_data->paypal_order_id', $paypalOrderId)->firstOrFail();

                DB::transaction(function () use ($payment, $result) {
                    $payment->update([
                        'transaction_id' => $result['id'] ?? $payment->meta_data['paypal_order_id'],
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    $payment->order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'paid_at' => now(),
                    ]);
                });

                return redirect(config('app.frontend_url') . "/payment-success?order=" . $payment->order->order_number);
            }
        } catch (\Exception $e) {
            Log::error("PayPal Success Error: " . $e->getMessage());
        }

        return redirect(config('app.frontend_url') . "/payment-failed");
    }

    public function paypalWebhook(Request $request)
    {
        $payload = $request->all();
        $eventType = $payload['event_type'] ?? null;

        if ($eventType == 'PAYMENT.CAPTURE.COMPLETED') {
            $paypalOrderId = $payload['resource']['supplementary_data']['related_id']['order_id'] ?? null;

            if ($paypalOrderId) {
                $payment = Payment::where('meta_data->paypal_order_id', $paypalOrderId)->first();

                if ($payment && !$payment->paid_at) {
                    DB::transaction(function () use ($payment, $payload) {
                        $payment->update([
                            'transaction_id' => $payload['resource']['id'],
                            'status' => 'paid',
                            'meta_data' => array_merge((array)$payment->meta_data, ['webhook_payload' => $payload]),
                            'paid_at' => now()
                        ]);

                        $payment->order->update([
                            'payment_status' => 'paid',
                            'status' => 'processing',
                            'paid_at' => now()
                        ]);
                    });
                }
            }
        }

        return response()->json(['message' => 'Webhook processed']);
    }

    public function paypalCancel()
    {
        return redirect(config('app.frontend_url') . "/payment-cancelled");
    }

    private function formatPhone($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '0')) return '254' . substr($phone, 1);
        if (str_starts_with($phone, '7') || str_starts_with($phone, '1')) return '254' . $phone;
        return $phone;
    }

    private function convertToUSD($kes)
    {
        return round($kes / 129, 2);
    }
}
