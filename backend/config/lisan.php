<?php

/**
 * Lisan (project T-421) application settings.
 */
return [

    'brand' => [
        'name' => env('APP_NAME', 'Lisan'),
        'name_ar' => 'لسان',
        'tagline_en' => 'Speak it. Understand it.',
        'tagline_ar' => 'تكلّمها… وافهمها',
        'support_email' => env('LISAN_SUPPORT_EMAIL', 'support@lisan.academy'),
    ],

    'locales' => ['en', 'ar'],

    // Locales laid out right-to-left. Urdu is listed so a future lang/ur.json mirrors correctly; it is not offered yet.
    'rtl_locales' => ['ar', 'ur'],

    'gamification' => [
        'lesson_points' => 10,   // one-time reward per completed lesson
        'level_step' => 100,     // points per level
        'leaderboard_size' => 20,
    ],

    'currency' => 'SAR',

    'vat_rate' => (float) env('LISAN_VAT_RATE', 15),

    /*
     * Seller details printed on tax invoices (ZATCA). Replace with the real legal entity once confirmed by the CTO.
     */
    'seller' => [
        'name' => env('LISAN_SELLER_NAME', 'Lisan Learning Co.'),
        'name_ar' => env('LISAN_SELLER_NAME_AR', 'شركة لسان للتعليم'),
        'vat_number' => env('LISAN_SELLER_VAT', '300000000000003'),
        'cr_number' => env('LISAN_SELLER_CR', '1010000000'),
        'address' => env('LISAN_SELLER_ADDRESS', 'Riyadh, Kingdom of Saudi Arabia'),
    ],

    'payments' => [
        /* sandbox | alinma */
        'gateway' => env('PAYMENT_GATEWAY', 'sandbox'),

        'alinma' => [
            'base_url' => env('ALINMA_PAY_BASE_URL', 'https://sandbox.alinmapay.com.sa/api'),
            'merchant_id' => env('ALINMA_PAY_MERCHANT_ID'),
            'terminal_id' => env('ALINMA_PAY_TERMINAL_ID'),
            'api_key' => env('ALINMA_PAY_API_KEY'),
            'secret' => env('ALINMA_PAY_SECRET'),
            'webhook_secret' => env('ALINMA_PAY_WEBHOOK_SECRET'),
            'apple_pay_merchant_id' => env('APPLE_PAY_MERCHANT_ID'),
            'timeout' => 20,
        ],

        'sandbox' => [
            'webhook_secret' => env('SANDBOX_WEBHOOK_SECRET', 'sandbox-secret'),
        ],
    ],

    'live' => [
        /* jitsi | external */
        'provider' => env('LIVE_PROVIDER', 'jitsi'),
        'jitsi_domain' => env('JITSI_DOMAIN', 'meet.jit.si'),
    ],
];
