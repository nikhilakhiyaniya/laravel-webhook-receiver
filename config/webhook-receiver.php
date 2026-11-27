<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Replay Protection Window (Seconds)
    |--------------------------------------------------------------------------
    */
    'tolerance_seconds' => 300,

    /*
    |--------------------------------------------------------------------------
    | Deduplication TTL (Seconds)
    |--------------------------------------------------------------------------
    */
    'dedup_ttl_seconds' => 86400,

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    */
    'cache_prefix' => 'webhook_dedup:',

    /*
    |--------------------------------------------------------------------------
    | Configured Providers
    |--------------------------------------------------------------------------
    */
    'providers' => [
        'stripe' => [
            'secret' => env('STRIPE_WEBHOOK_SECRET', ''),
            'driver' => 'timestamped_hmac',
            'header' => 'Stripe-Signature',
        ],
        'github' => [
            'secret' => env('GITHUB_WEBHOOK_SECRET', ''),
            'driver' => 'hmac_sha256',
            'header' => 'X-Hub-Signature-256',
        ],
        'meta' => [
            'secret' => env('META_APP_SECRET', ''),
            'driver' => 'hmac_sha256',
            'header' => 'X-Hub-Signature-256',
        ],
    ],
];
