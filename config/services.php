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

    // Lenco by Broadpay: online payment of plan invoices (mobile money & card). Off until enabled.
    // Keys live only in the hosting provider's encrypted environment, never in git.
    'lenco' => [
        'enabled' => (bool) env('LENCO_ENABLED', false),
        'base_url' => rtrim((string) env('LENCO_BASE_URL', 'https://api.lenco.co/access/v2'), '/'),
        'secret_key' => env('LENCO_SECRET_KEY'),
        'public_key' => env('LENCO_PUBLIC_KEY'),
        'widget_url' => env('LENCO_WIDGET_URL', 'https://pay.lenco.co/js/v1/inline.js'),
        'currency' => 'ZMW',
    ],

    // WaAPI (WhatsApp API): OTP, phone verification, notifications & payslip delivery.
    // Keys live only in the hosting provider's encrypted environment, never in git.
    'waapi' => [
        'enabled' => (bool) env('WAAPI_ENABLED', false),
        'base_url' => rtrim((string) env('WAAPI_BASE_URL', 'https://waapi.app/api/v1'), '/'),
        'instance_id' => env('WAAPI_INSTANCE_ID'),
        'token' => env('WAAPI_API_TOKEN'),
        'admin_phone' => env('WAAPI_ADMIN_PHONE'),
        'timeout' => (int) env('WAAPI_TIMEOUT', 15),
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

];
