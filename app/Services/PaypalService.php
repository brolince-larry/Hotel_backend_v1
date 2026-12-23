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
        $response = Http::asForm()
            ->withBasicAuth($this->clientId, $this->secret)
            ->post($this->baseUrl.'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (!$response->successful()) {
            throw new \Exception('PayPal access token request failed');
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

        if (!$response->successful()) {
            logger()->error('PayPal create order failed', ['status' => $response->status()]);
            throw new \Exception('PayPal order creation failed');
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


    /**
     * Verify a webhook delivery really came from PayPal.
     */
    public function verifyWebhook(array $headers, string $rawBody): bool
    {
        $webhookId = config('paypal.webhook_id');
        $event = json_decode($rawBody, true);

        if (!$webhookId || !is_array($event)) {
            return false;
        }

        $get = fn ($k) => $headers[$k][0] ?? null;

        try {
            $response = Http::withToken($this->accessToken())
                ->post($this->baseUrl.'/v1/notifications/verify-webhook-signature', [
                    'auth_algo' => $get('paypal-auth-algo'),
                    'cert_url' => $get('paypal-cert-url'),
                    'transmission_id' => $get('paypal-transmission-id'),
                    'transmission_sig' => $get('paypal-transmission-sig'),
                    'transmission_time' => $get('paypal-transmission-time'),
                    'webhook_id' => $webhookId,
                    'webhook_event' => $event,
                ]);
        } catch (\Throwable $e) {
            return false;
        }

        return $response->successful()
            && ($response->json('verification_status') === 'SUCCESS');
    }
}
