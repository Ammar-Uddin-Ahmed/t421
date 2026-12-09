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
        'phrase_points' => (int) env('LISAN_PHRASE_POINTS', 0),   // listening earns no points; raise when voice scoring ships
        'grace_days_per_week' => (int) env('LISAN_GRACE_DAYS_PER_WEEK', 2),   // Monday to Sunday, learner's timezone
    ],

    'learning' => [
        // Later steps stay locked until the current one is done.
        'sequential_unlock' => (bool) env('LISAN_SEQUENTIAL_UNLOCK', true),
    ],

    /*
     * App profile: one platform, two branded front ends (Lisan Pro = Arabic, Lisan Quran). LISAN_APP picks the
     * profile for this deployment; the accent is the family name and accent_hex the value already used by the mobile app. Mobile mirrors
     * this in app.config.js (extra.appProfile). Logos and icons are not part of the profile.
     */
    'app' => env('LISAN_APP', 'combined'),
    // Two websites, one backend: hosts (with port when not 80/443) that serve each site, comma separated.
    'app_hosts' => [
        'pro' => array_filter(explode(',', (string) env('LISAN_PRO_HOSTS', ''))),
        'quran' => array_filter(explode(',', (string) env('LISAN_QURAN_HOSTS', ''))),
    ],
    // Public base URLs, used to link from one site to the other.
    'app_urls' => [
        'pro' => env('LISAN_PRO_URL'),
        'quran' => env('LISAN_QURAN_URL'),
    ],
    'apps' => [
        // accent_hex mirrors mobile/app.config.js; the web matches mobile (docs/brand/37 s1).
        'combined' => ['name' => 'Lisan', 'accent' => 'teal', 'accent_hex' => '#0B5D4B', 'data_app' => 'combined'],
        'pro' => ['name' => 'Lisan Pro', 'accent' => 'teal', 'accent_hex' => '#3A5A50', 'data_app' => 'pro'],
        'quran' => ['name' => 'Lisan Quran', 'accent' => 'emerald', 'accent_hex' => '#187A56', 'data_app' => 'quran'],
    ],

    // Admin and tutor panels: shorter than the 30-day parent and learner tokens (config/sanctum.php). No "remember me".
    'staff_session' => [
        'idle_minutes' => (int) env('LISAN_STAFF_IDLE_MINUTES', 30),
        'absolute_hours' => (int) env('LISAN_STAFF_ABSOLUTE_HOURS', 8),
    ],

    /*
     * Parent consent. The version is bumped whenever the consent text changes; consent given for an older version
     * stops counting and the parent is asked again. The text is a DRAFT for counsel (docs/research/31).
     */
    'consent' => [
        'version' => env('LISAN_CONSENT_VERSION', '2026-12-draft-1'),
    ],

    // Features the brief calls "Later": all off until built.
    'features' => [
        'voice_scoring' => (bool) env('LISAN_FEATURE_VOICE_SCORING', false),
        'ai_tutor' => (bool) env('LISAN_FEATURE_AI_TUTOR', false),
        'expert_booking' => (bool) env('LISAN_FEATURE_EXPERT_BOOKING', false),
        // Quran reader for child profiles. OFF by default and in every release; see QuranReaderTest.
        'quran_reader' => (bool) env('LISAN_FEATURE_QURAN_READER', false),
        // Verse of the day on the home page and dashboard. OFF until the scholarly board approves a verse list.
        'verse_of_the_day' => (bool) env('LISAN_FEATURE_VERSE_OF_THE_DAY', false),
        'kids_mode' => (bool) env('LISAN_FEATURE_KIDS_MODE', false),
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
