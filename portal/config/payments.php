<?php

return [
    // chapa_v2 (preferred) or chapa_v1 (only if the merchant account has v1 only — never mix).
    // 'fake' is for local development and automated tests and refuses to run in production.
    'driver' => env('PAYMENT_DRIVER', 'chapa_v2'),

    'chapa' => [
        'api_version' => env('CHAPA_API_VERSION', 'v2'),
        'base_url' => env('CHAPA_BASE_URL', 'https://api.chapa.global'),
        'v1_base_url' => env('CHAPA_V1_BASE_URL', 'https://api.chapa.co'),
        'private_key' => env('CHAPA_PRIVATE_KEY'),
        'webhook_secret' => env('CHAPA_WEBHOOK_SECRET'),
        'mode' => env('CHAPA_MODE', 'test'), // test | live
        'timeout' => (int) env('CHAPA_TIMEOUT', 20),
    ],

    'attempt_ttl_minutes' => (int) env('PAYMENT_ATTEMPT_TTL', 60),
    // Bounded backoff (minutes) for re-verification of pending attempts.
    'verify_backoff' => [1, 5, 15, 60, 240, 720],
];
