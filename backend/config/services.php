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

    // HadeethEnc (hadeethenc.com): translated hadith with grade, references and explanation, used by the hadith import.
    // Free, no key; content must be shown unchanged and credited to HadeethEnc.com.
    'hadeethenc' => [
        'base_url' => env('HADEETHENC_BASE_URL', 'https://hadeethenc.com/api/v1'),
        'timeout' => (int) env('HADEETHENC_TIMEOUT', 20),
    ],

    // QuranEnc (quranenc.com): translations of the meanings of the Quran, used by the Quran translation import. Free, no key.
    'quranenc' => [
        'base_url' => env('QURANENC_BASE_URL', 'https://quranenc.com/api/v1'),
        'timeout' => (int) env('QURANENC_TIMEOUT', 30),
    ],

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

];
