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
    public function pay(Request $request, string $order, MpesaService $mpesa, PaypalService $paypal)
    {
        $order = Order::where('order_number', $order)
            ->when(ctype_digit($order), fn ($q) => $q->orWhere('id', (int) $order))
            ->firstOrFail();

        $request->validate([
            'method' => 'required|in:cash,paypal,mpesa',
            'phone' => 'required_if:method,mpesa',
        ]);

        if ($order->payment_status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['error' => 'This order cannot be paid'], 409);
        }

        // create payment record
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $request->input('method'),
            'amount' => $order->total_price,
        ]);

        // normalize the method
        $method = strtolower(trim($request->input('method'))); // <-- fixed here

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
                if (!preg_match('/^254[17]\d{8}$/', $phone)) {
                    return response()->json(['error' => 'Enter a valid Safaricom number, e.g. 0712345678'], 422);
                }

                try {
                    $response = $mpesa->stkPush($phone, $order->total_price, $order->id);
                } catch (\Throwable $e) {
                    logger()->error('MPESA STK failed', ['message' => $e->getMessage()]);
                    return response()->json(['error' => 'M-Pesa is unavailable. Please try again or pay by cash.'], 502);
                }

                if (($response['ResponseCode'] ?? null) !== '0' || empty($response['CheckoutRequestID'])) {
                    logger()->error('MPESA STK rejected', ['response' => $response]);
                    return response()->json([
                        'error' => 'M-Pesa rejected the request',
                        'message' => $response['errorMessage'] ?? $response['ResponseDescription'] ?? null,
                    ], 502);
                }

                $payment->update(['meta_data' => [
                    'checkout_request_id' => $response['CheckoutRequestID'],
                ]]);

                return response()->json([
                    'status' => 'stk_sent',
                    'message' => 'STK push sent. Complete payment on your phone.',
                    'data' => [
                        'CustomerMessage' => $response['CustomerMessage'] ?? null,
                        'CheckoutRequestID' => $response['CheckoutRequestID'],
                    ]
                ]);

            case 'paypal':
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

                    return response()->json(['error' => 'PayPal failed'], 500);
                }

            default:
                return response()->json([
                    'error' => 'Invalid payment method'
                ], 400);
        }
    }

    // Confirm cash payments
    public function confirmCash(Order $order)
    {
        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Order is already paid'], 409);
        }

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
        $secret = config('services.mpesa.callback_secret');
        if (!$secret || !hash_equals((string) $secret, (string) $request->query('token'))) {
            abort(403);
        }

        $callback = $request->input('Body.stkCallback', []);
        $ack = response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);

        $checkoutId = $callback['CheckoutRequestID'] ?? null;
        if (!$checkoutId || (int) ($callback['ResultCode'] ?? -1) !== 0) {
            return $ack; // failed/cancelled by the customer: nothing to mark as paid
        }

        $payment = Payment::where('meta_data->checkout_request_id', $checkoutId)->first();
        if (!$payment || $payment->paid_at) {
            return $ack;
        }

        $items = collect($callback['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');

        if ((float) $items->get('Amount', 0) < (float) $payment->amount) {
            logger()->warning('MPESA amount mismatch', ['payment_id' => $payment->id]);
            return $ack;
        }

        $payment->update([
            'transaction_id' => $items->get('MpesaReceiptNumber'),
            'meta_data' => array_merge($payment->meta_data ?? [], ['callback' => $callback]),
            'paid_at' => now(),
        ]);

        $payment->order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing'
        ]);

        return $ack;
    }

    public function paypalSuccess(Request $request)
    {
        $paypalOrderId = $request->token;

        return redirect(
            config('app.frontend_url') . "/payment-success?token=" . urlencode((string) $paypalOrderId)
        );
    }

    public function paypalCancel()
    {
        return redirect(
            config('app.frontend_url') . "/payment-cancelled"
        );
    }

    public function paypalWebhook(Request $request, PaypalService $paypal)
    {
        if (!$paypal->verifyWebhook($request->headers->all(), $request->getContent())) {
            abort(403);
        }

        $payload = $request->all();

        if (($payload['event_type'] ?? null) !== 'PAYMENT.CAPTURE.COMPLETED') {
            return response()->json(['message' => 'ignored']);
        }

        $resource = $payload['resource'] ?? [];
        $paypalOrderId = $resource['supplementary_data']['related_id']['order_id'] ?? null;

        if (!$paypalOrderId) {
            return response()->json(['message' => 'paypal order id missing'], 400);
        }

        $payment = Payment::where('meta_data->paypal_order_id', $paypalOrderId)->first();

        if (!$payment) {
            return response()->json(['message' => 'unknown payment'], 404);
        }

        if ($payment->paid_at) {
            return response()->json(['message' => 'already paid']);
        }

        $payment->update([
            'transaction_id' => $resource['id'] ?? null,
            'meta_data' => array_merge($payment->meta_data ?? [], ['webhook' => $payload]),
            'paid_at' => now()
        ]);

        $payment->order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing'
        ]);

        return response()->json(['message' => 'paypal payment success']);
    }

    private function convertToUSD($kes)
    {
        $rate = 130;
        return round($kes / $rate, 2);
    }
}
