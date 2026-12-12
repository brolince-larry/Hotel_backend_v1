<?php

namespace App\Services;

    use App\Models\Order;
    use Illuminate\Support\Facades\Http;

class PaypalService
{
    /**
     * Create a new class instance.
     */protected $baseUrl;
    protected $clientId;
     protected $secret;

    public function __construct()
    {

        $mode=config('paypal.mode');
        $this->baseUrl =$mode ==='live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
        $this->clientId = config("paypal.{$mode}.client_id");
        $this->secret = config("paypal.{$mode}.client_secret");
    }
    private function accessToken()
    {
        logger('PayPal client', [
            'client_id' => $this->clientId,
            'secret_present' => !empty($this->secret),
            'base_url' => $this->baseUrl,
        ]);

        $response = Http::asForm()
            ->withBasicAuth($this->clientId, $this->secret)
            ->post($this->baseUrl.'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        logger('PayPal token response', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if (!$response->successful()) {
            throw new \Exception('Access token failed: '.$response->body());
        }

        return $response['access_token'];
    }
    public function createOrder($amount, $orderId)
    {
        logger('Creating PayPal order', [
            'amount' => $amount,
            'order_id' => $orderId
        ]);

        $token = $this->accessToken();

        $response = Http::withToken($token)
            ->post($this->baseUrl.'/v2/checkout/orders', [
                "intent" => "CAPTURE",
                "purchase_units" => [[
                    "reference_id" => $orderId,
                    "amount" => [
                        "currency_code" => "USD",
                        "value" => $amount
                    ]
                ]],
                "application_context" => [
                    "return_url" => route('paypal.success'),
                    "cancel_url" => route('paypal.cancel')
                ]
            ]);

        logger('PayPal create order response', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if (!$response->successful()) {
            throw new \Exception('PayPal error: '.$response->body());
        }

        $data = $response->json();

        foreach ($data['links'] as $link) {
            if ($link['rel'] === 'approve') {
                return [
                    'approval_url' => $link['href'],
                    'paypal_order_id' => $data['id']
                ];
            }
        }

        throw new \Exception('Approval link not found');
    }
    public function captureOrder($paypalOrderId)
    {
        $token = $this->accessToken();

        $response = Http::withToken($token)
            ->withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->post($this->baseUrl . "/v2/checkout/orders/{$paypalOrderId}/capture");

        logger('PayPal capture response', [
            'status' => $response->status(),
            'body' => $response->json(),
        ]);

        if (!$response->successful()) {
            throw new \Exception('PayPal Capture Failed: ' . $response->body());
        }

        return $response->json();
    }

}
