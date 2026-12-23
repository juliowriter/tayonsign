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

    'tayon' => [
        // Email validation
        'api_url' => env('TAYON_API_URL', 'https://contact-api.tayon.ai'),
        'validate_token' => env('TAYON_VALIDATE_EMAIL_TOKEN'),
        'validate_fake' => env('TAYON_VALIDATE_EMAIL_FAKE', false),
        // Laravel app.tayon.ai /api/v1/sign
        'sign_url' => env('TAYON_SIGN_API_URL', 'https://app.tayon.ai'),
        'sign_fake' => env('TAYON_SIGN_FAKE', false),
        // show the CRM buttons (pick contacts, import PDFs, save back). On in prod (API live since 2026-11-21); false hides them in an emergency.
        'sign_enabled' => env('TAYON_SIGN_ENABLED', true),
        // Tayon launch (Apps → Doc Sign): code exchange at app.tayon.ai
        'app_url' => rtrim((string) env('TAYON_APP_URL', 'https://app.tayon.ai'), '/'),
        'launch_secret' => env('TAYON_LAUNCH_SECRET'),
        'launch_fake' => env('TAYON_LAUNCH_FAKE', false),
    ],

    'rexset' => [
        'url' => env('REXSET_EMAIL_API_URL', 'https://send.rexset.com/send.php'),
        'key' => env('REXSET_EMAIL_API_KEY'),
        'from' => env('MAIL_FROM_ADDRESS', 'sign-notifications@tayon.app'),
        'from_name' => env('MAIL_FROM_NAME', 'TayonSign by Tayon'),
    ],

];
