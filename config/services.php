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

    // n8n automations (local Docker). Empty URL = Laravel simply doesn't call n8n.
    'n8n' => [
        'order_paid_url' => env('N8N_ORDER_PAID_URL'),
        'token' => env('N8N_WEBHOOK_TOKEN'),
        'timeout' => 5,
        'support_url' => env('N8N_SUPPORT_URL'),
        'support_timeout' => 20,
    ],

    // Shared support mailbox: fallback when the n8n support flow is not reachable.
    'support' => [
        'inbox' => env('SUPPORT_INBOX', 'support@loopcasts.example'),
    ],

];
