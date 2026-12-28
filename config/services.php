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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Local-only UPI Intent testing page (routes/web.php's /local-upi-test,
    // registered only when APP_ENV=local). No real Merchant VPA ships with
    // the codebase — LOCAL_UPI_TEST_VPA is intentionally left unset in .env
    // until a real test VPA is supplied; the page detects this and disables
    // its Google Pay button rather than inventing a fake one.
    'local_upi_test' => [
        'vpa' => env('LOCAL_UPI_TEST_VPA'),
        'payee_name' => env('LOCAL_UPI_TEST_PAYEE_NAME', 'Sri Sindhu Jewellery'),
    ],

];
