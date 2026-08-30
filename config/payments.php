<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Reference Prefixes
    |--------------------------------------------------------------------------
    |
    | These prefixes are used when generating unique payment references
    | for different payment types across the application.
    |
    */
    'prefixes' => [
        'wallet' => 'VO-WT-',
        'escrow' => 'VO-ESC-',
        'subscription' => 'VO-SUB-',
        'bank_transfer' => 'VO-BT-',
        'general' => 'VO-',
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Currencies
    |--------------------------------------------------------------------------
    |
    | List of currencies supported by the payment gateway integrations.
    |
    */
    'currencies' => ['NGN', 'GHS', 'ZAR', 'USD'],

    /*
    |--------------------------------------------------------------------------
    | Stale Payment Timeout
    |--------------------------------------------------------------------------
    |
    | Number of hours after which a pending payment is considered stale
    | and can be automatically cancelled.
    |
    */
    'stale_timeout_hours' => 1,

    /*
    |--------------------------------------------------------------------------
    | Webhook Security
    |--------------------------------------------------------------------------
    |
    | Paystack signs every webhook with HMAC-SHA512 (the primary control).
    | IP allowlisting is defence-in-depth. Set PAYSTACK_WEBHOOK_IPS to a
    | comma-separated list of Paystack's published webhook IPs, or set
    | PAYSTACK_VERIFY_WEBHOOK_IP=false to rely on signature verification
    | only (recommended when the app sits behind a proxy/CDN).
    |
    */
    'webhook' => [
        'verify_ip' => env('PAYSTACK_VERIFY_WEBHOOK_IP', true),
        'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYSTACK_WEBHOOK_IPS', '52.31.139.75,52.49.173.169,54.87.8.170,54.166.161.140'))))),
    ],
];
