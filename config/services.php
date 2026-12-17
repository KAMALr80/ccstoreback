<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'erp' => [
        'order_webhook_url' => env('ERP_ORDER_WEBHOOK_URL'),
        'webhook_secret'    => env('ERP_WEBHOOK_SECRET'),
        'internal_key'      => env('INTERNAL_API_KEY'),
    ],

    // The homepage config the storefront shows (its NEXT_PUBLIC_HOMEPAGE_CLIENT). Customer emails take the store's
    // name, phone and email from its site settings.
    'frontend' => [
        'client_key' => env('FRONTEND_CLIENT_KEY', 'central-cstore'),
    ],

];
