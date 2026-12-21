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

    /*
    |--------------------------------------------------------------------------
    | Stripe membership subscriptions
    |--------------------------------------------------------------------------
    |
    | One Stripe Price ID per commitment frequency. The IDs are supplied via
    | environment variables so real prices can be plugged in per deployment.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'gbp'),
        'prices' => [
            'monthly' => env('STRIPE_PRICE_MONTHLY'),
            'quarterly' => env('STRIPE_PRICE_QUARTERLY'),
            'yearly' => env('STRIPE_PRICE_YEARLY'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Membership fees
    |--------------------------------------------------------------------------
    |
    | The per-child membership fee in minor units (e.g. pence). Administrators
    | can override this at runtime; the value here is only the fallback.
    |
    */

    'membership' => [
        'child_fee_cents' => (int) env('MEMBERSHIP_CHILD_FEE_CENTS', 0),
    ],

];
