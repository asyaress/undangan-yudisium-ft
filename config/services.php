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

    /*
    | Bearer token untuk APK scanner panitia (tanpa login akun). Samakan dengan konstanta di aplikasi Android.
    */
    'mobile_scanner_key' => env('MOBILE_SCANNER_KEY') ?: 'YFT-SCANNER-FT-INTERNAL-83P3',

    /*
    | Saklar hari H: bila true, PWA /scan/ boleh dipakai tanpa login (siapa pun yang membuka /scan/ bisa check-in).
    | Matikan lagi (false / hapus baris) setelah acara, lalu php artisan config:clear.
    */
    'scan_public' => filter_var(env('SCAN_TANPA_LOGIN', false), FILTER_VALIDATE_BOOL),

];
