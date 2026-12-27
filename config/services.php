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

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
    ],

    'bot' => [
        'cron_secret' => env('BOT_CRON_SECRET', ''),
    ],


    'rois_os' => [
        'webhook_url' => env('ROIS_OS_WEBHOOK_URL', ''),
        'webhook_secret' => env('ROIS_OS_WEBHOOK_SECRET', ''),
        'internal_url' => env('ROIS_INTERNAL_WEB2_URL', ''),
        'hmac_secret' => env('ROIS_WEBHOOK_SECRET', ''),
    ],


    'sso' => [
        'shared_secret' => env('SSO_SHARED_SECRET', ''),
        'mapped_admin_email' => env('SSO_MAPPED_ADMIN_EMAIL', ''),
        'audience' => env('APP_SSO_AUDIENCE', 'rok-db'),
    ],

];
