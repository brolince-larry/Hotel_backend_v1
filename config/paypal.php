<?php

return [

    'mode' => env('PAYPAL_MODE', 'sandbox'),

    'webhook_id' => env('PAYPAL_WEBHOOK_ID'),

    'currency' => env('PAYPAL_CURRENCY', 'USD'),

    'sandbox' => [
        'client_id' => env('PAYPAL_SANDBOX_CLIENT_ID'),
        'client_secret' => env('PAYPAL_SANDBOX_SECRET'),
    ],

    'live' => [
        'client_id' => env('PAYPAL_LIVE_CLIENT_ID'),
        'client_secret' => env('PAYPAL_LIVE_SECRET'),
    ],
];
