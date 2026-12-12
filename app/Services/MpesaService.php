<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    protected $baseUrl;
    protected $shortcode;
    protected $passkey;
    protected $callbackUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.mpesa.base_url');
        $this->shortcode = config('services.mpesa.shortcode');
        $this->passkey = config('services.mpesa.passkey');
        $this->callbackUrl = config('services.mpesa.callback_url');
    }

    public function stkPush($phone, $amount, $orderNumber)
    {
        $timestamp = now()->format('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $payload = [
            "BusinessShortCode" => $this->shortcode,
            "Password" => $password,
            "Timestamp" => $timestamp,
            "TransactionType" => "CustomerPayBillOnline",
            "Amount" => $amount,
            "PartyA" => $phone,
            "PartyB" => $this->shortcode,
            "PhoneNumber" => $phone,
            "CallBackURL" => $this->callbackUrl,
            "AccountReference" => "ORDER-$orderNumber",
            "TransactionDesc" => "Order Payment"
        ];

        Log::info('MPESA STK REQUEST', $payload);

        $token = $this->accessToken();

        if (!$token) {
            Log::error('MPESA STK PUSH FAILED: Access token is null');
            throw new \Exception('MPESA access token not generated');
        }

        $response = Http::timeout(60)
            ->withToken($token)
            ->post($this->baseUrl.'/mpesa/stkpush/v1/processrequest', $payload);

        Log::info('MPESA RESPONSE', $response->json());

        return $response->json();
    }

    protected function accessToken()
    {
        try {
            $response = Http::withBasicAuth(
                config('services.mpesa.consumer_key'),
                config('services.mpesa.consumer_secret')
            )->get($this->baseUrl.'/oauth/v1/generate?grant_type=client_credentials');


            return $response['access_token'] ?? null;
        } catch (\Exception $e) {
            Log::error('MPESA TOKEN ERROR', ['message' => $e->getMessage()]);
            throw $e;
        }
    }

}
