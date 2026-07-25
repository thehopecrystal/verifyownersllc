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
        'wallet'        => 'VO-WT-',
        'escrow'        => 'VO-ESC-',
        'subscription'  => 'VO-SUB-',
        'bank_transfer' => 'VO-BT-',
        'general'       => 'VO-',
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
];
