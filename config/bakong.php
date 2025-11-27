<?php

return [
    'enabled' => env('BAKONG_ENABLED', true),
    'environment' => env('BAKONG_ENV', 'production'),

    'dev_token' => env('BAKONG_DEV_TOKEN'),
    'bank_account' => env('BAKONG_BANK_ACCOUNT'),
    'merchant_name' => env('BAKONG_MERCHANT_NAME'),
    'merchant_city' => env('BAKONG_MERCHANT_CITY'),
    'purpose' => env('BAKONG_PURPOSE', 'Order Payment'),

    'currency' => env('BAKONG_DEFAULT_CURRENCY', 'USD'),

    'dynamic_expiration_minutes' => env('BAKONG_DYNAMIC_EXPIRATION_MINUTES', 30),

    'base_urls' => [
        'production' => 'https://api-bakong.nbc.gov.kh/v1',
        'sit' => 'https://sit-api-bakong.nbc.gov.kh/v1',
    ],

    'poll_interval_seconds' => env('BAKONG_POLL_INTERVAL_SECONDS', 20),
];


