<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Automatic sharing of newly published public news and events. Leave blank to switch off.
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'channel' => env('TELEGRAM_CHANNEL'), // e.g. @espho_ethiopia or -100123456789
        'bot_username' => env('TELEGRAM_BOT_USERNAME'), // without @, used for "Connect Telegram" links
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'), // random string; Telegram echoes it in a header
    ],
    // Approximate location of sign-ins (country/city from the IP address), used by the sign-in log and new-place alerts.
    // 'ipwho' asks ipwho.is (free, HTTPS, no key). 'none' turns lookups off. A Cloudflare CF-IPCountry header is always used when present.
    'geoip' => [
        'provider' => env('GEOIP_PROVIDER', 'ipwho'),
        'timeout' => (int) env('GEOIP_TIMEOUT', 4),
    ],
    'facebook' => [
        'page_id' => env('FACEBOOK_PAGE_ID'),
        'page_token' => env('FACEBOOK_PAGE_TOKEN'),
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v21.0'),
    ],

];
