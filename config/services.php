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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'telegram' => [
        'bot_token'      => env('TELEGRAM_BOT_TOKEN'),
        'bot_username'   => env('TELEGRAM_BOT_USERNAME'), // without @, for t.me deep links from the site chat
        'chat_id'        => env('TELEGRAM_CHAT_ID'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    // hippo.uz business register (company by INN). Uses the token if set, else username + password.
    'hippo' => [
        'url'      => env('HIPPO_URL'),
        'token'    => env('HIPPO_TOKEN'),
        'username' => env('HIPPO_USERNAME'),
        'password' => env('HIPPO_PASSWORD'),
    ],

    // Manufacturer's download pages (drivers, utilities), linked from the product and support pages
    'xprinter' => [
        'downloads_url'       => 'https://www.xprintertech.com/download.html',
        'model_downloads_url' => 'https://www.xprintertech.com/download-list.html',
    ],

    // Analytics counters and search console ownership codes; empty = tag not rendered
    'google' => [
        'analytics_id'      => env('GOOGLE_ANALYTICS_ID'),
        'site_verification' => env('GOOGLE_SITE_VERIFICATION'),
    ],

    'yandex' => [
        'metrica_id'   => env('YANDEX_METRICA_ID'),
        'verification' => env('YANDEX_VERIFICATION'),
        'maps_key'     => env('YANDEX_MAPS_KEY'), // JavaScript API v3; public in the page, so limit it by HTTP Referer. Empty = text field only
    ],

];
