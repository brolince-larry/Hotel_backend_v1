<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MpesaService;
use App\Services\PaypalService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function pay(Request $request, Order $order, MpesaService $mpesa, PaypalService $paypal)
    {
        logger('PAY METHOD HIT', $request->all());

        $request->validate([
            'method' => 'required|in:cash,paypal,mpesa',
            'phone' => 'required_if:method,mpesa',
        ]);

        // create payment record
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $request->input('method'), // <-- fixed here
            'amount' => $order->total_price,
        ]);

        // normalize the method
        $method = strtolower(trim($request->input('method'))); // <-- fixed here
        logger('NORMALIZED METHOD', ['value' => $method]);

        // handle payment types
        switch ($method) {
            case 'cash':
                return response()->json([
                    'status' => 'pending',
                    'message' => 'Please make cash payment to the cashier'
                ]);

            case 'mpesa':
                $phone = preg_replace('/[^0-9]/', '', $request->input('phone'));
                if (str_starts_with($phone, '0')) {
                    $phone = '254'.substr($phone, 1);
                }elseif (
                    str_starts_with($phone, '7') || str_starts_with($phone, '1')
                ){
                    $phone = '254'.$phone;
                }
                $response = $mpesa->stkPush(
                    $phone,
                    $order->total_price,
                    $order->id
                );

                return response()->json([
                    'status' => 'stk_sent',
                    'message' => 'STK push sent. Complete payment on your phone.',
                    'data' => $response
                ]);

            case 'paypal':
                logger('PAYPAL BLOCK HIT');
                try {
                    $usd = $this->convertToUSD($order->total_price);

                    $response = $paypal->createOrder($usd, $order->id);

                    // store PayPal order ID in meta_data
                    $payment->update([
                        'meta_data' => [
                            'paypal_order_id' => $response['paypal_order_id'],
                        ]
                    ]);

                    return response()->json([
                        'status' => 'redirect',
                        'data' => $response
                    ]);
                } catch (\Exception $e) {
                    logger('PayPal error', [
                        'message' => $e->getMessage()
                    ]);

                    return response()->json([
                        'error' => 'PayPal failed',
                        'details' => $e->getMessage()
                    ], 500);
                }

            default:
                return response()->json([
                    'error' => 'Invalid payment method',
                    'received' => $method
                ], 400);
        }
    }

    // Confirm cash payments
    public function confirmCash(Order $order)
    {
        $payment = $order->payment()->firstOrCreate(
            [],
            [
                'amount' => $order->total_price,
                'method' => 'cash',
                'order_id' => $order->id
            ]
        );

        $payment->update([
            'transaction_id' => 'CASH-' . time(),
            'paid_at' => now(),
        ]);

        $order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing'
        ]);

        return response()->json([
            'message' => 'Payment has been confirmed',
        ]);
    }

    public function mpesaCallback(Request $request)
    {
        $data = $request->all();
        $orderId = $data['Body']['stkCallback']['CallbackMetadata']['Item'][1]['Value'];
        $payment = Payment::where('order_id', $orderId)->first();

        $payment->update([
            'transaction_id' => $data['Body']['stkCallback']['CallbackMetadata']['Item'][1]['Value'],
            'meta_data' => $data,
            'paid_at' => now()
        ]);

        $payment->order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing'
        ]);

        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Payment has been confirmed',
        ]);
    }

    public function paypalSuccess(Request $request)
    {
        $paypalOrderId = $request->token;

        return redirect(
            config('app.frontend_url') . "/payment-success?token={$paypalOrderId}"
        );
    }

    public function paypalCancel()
    {
        return redirect(
            config('app.frontend_url') . "/payment-cancelled"
        );
    }

    public function paypalWebhook(Request $request)
    {
        $payload = $request->all();
        logger('paypal webhook', $payload);

        $eventType = $payload['event_type'] ?? null;

        if ($eventType == 'PAYMENT.CAPTURE.COMPLETED') {
            $resource = $payload['resource'] ?? null;
            $paypalOrderId = $resource['supplementary_data']['related_id']['order_id'] ?? null;

            if (!$paypalOrderId) {
                return response()->json(['message' => 'paypal order id missing'], 400);
            }

            $payment = Payment::where('meta_data->paypal_order_id', $paypalOrderId)->first();

            if ($payment->paid_at) {
                return response()->json(['message' => 'already paid']);
            }

            $payment->update([
                'transaction_id' => $resource['id'] ?? null,
                'meta_data' => $payload,
                'paid_at' => now()
            ]);

            $payment->order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
                'status' => 'processing'
            ]);

            return response()->json(['message' => 'paypal payment success']);
        }
    }

    private function convertToUSD($kes)
    {
        $rate = 130;
        return round($kes / $rate, 2);
    }
}
