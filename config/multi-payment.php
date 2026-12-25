<?php

return
[
    // Local checkout simulation. Set PAYMENT_DEMO_MODE=false to use provider credentials.
    'demo_mode' => env('PAYMENT_DEMO_MODE', env('APP_ENV', 'production') === 'local'),
    'default' => env('PAYMENT_GATEWAY', 'razorpay'),
    'failovers' => [],
    'retries' => [
        'attempts' => 2,
        'sleep' => 1000, // milliseconds
    ],
    'logging' => [
        'channel' => env('PAYMENT_LOG_CHANNEL', 'daily'),
    ],
    'gateways' => [
        'razorpay' => [
            'key_id' => env('RAZORPAY_KEY'),
            'key_secret' => env('RAZORPAY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
            'test_mode' => env('RAZORPAY_TEST_MODE', true),
        ],
        'stripe' => [
            'public_key' => env('STRIPE_KEY'),
            'secret_key' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'test_mode' => env('STRIPE_TEST_MODE', true),
        ],
        'payu' => [
            'merchant_key' => env('PAYU_MERCHANT_KEY'),
            'salt' => env('PAYU_SALT'),
            'test_mode' => env('PAYU_TEST_MODE', true),
        ],
        'cashfree' => [
            'app_id' => env('CASHFREE_APP_ID'),
            'secret_key' => env('CASHFREE_SECRET_KEY'),
            'test_mode' => env('CASHFREE_TEST_MODE', true),
        ],
    ],
];
