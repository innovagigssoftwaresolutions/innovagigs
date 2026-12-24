<?php

return [
    'env' => env('BACHS_ENV', 'sandbox'),
    'base_url' => env(
        'BACHS_BASE_URL',
        env('BACHS_ENV', 'sandbox') === 'live'
            ? 'https://api.bachs.io'
            : 'https://sandbox-api.bachs.io'
    ),
    'api_key' => env('BACHS_API_KEY'),
    'webhook_secret' => env('BACHS_WEBHOOK_SECRET'),
    'merchant_id' => env('BACHS_MERCHANT_ID'),
    'request_timeout' => (int) env('BACHS_REQUEST_TIMEOUT', 30),
    'connect_timeout' => (int) env('BACHS_CONNECT_TIMEOUT', 10),
    'connect_enabled' => (bool) env('BACHS_CONNECT_ENABLED', false),
    'enabled' => (bool) env('BACHS_CONNECT_ENABLED', false),
    'supported_currencies' => ['NGN', 'USD'],
    'connect' => [
        // Default responsibility settings for newly created connected accounts.
        // Existing accounts keep whatever responsibilities Bachs returns (immutable).
        'losses_collector' => env('BACHS_LOSSES_COLLECTOR', 'bachs'),
        'fees_collector' => env('BACHS_FEES_COLLECTOR', 'platform'),
        'default_capabilities' => ['payouts'],
        'supported_countries' => ['NG', 'US', 'GB', 'CA', 'GH', 'KE', 'ZA', 'DE', 'FR', 'IE', 'NL', 'AU', 'AE', 'SG'],
    ],
];
