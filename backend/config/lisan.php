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

    // Every interface language the code knows. App\Support\Locales::offered() is what a visitor can choose.
    'locales' => ['en', 'ar', 'ur'],

    // F-043: languages whose strings are machine drafts. Each is offered only while its flag is on, and shows DRAFT.
    'draft_locales' => ['ur' => 'urdu'],

    // Locales laid out right-to-left.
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
        // Multi-factor sign-in on the admin and tutor panels (and the scholar portal once it exists): required, owner
        // decision D-2 (2026-12-10). Only a local troubleshooting override should ever set this to false.
        'mfa_required' => (bool) env('LISAN_STAFF_MFA_REQUIRED', true),
    ],

    /*
     * Parent consent. The version is bumped whenever the consent text changes; consent given for an older version
     * stops counting and the parent is asked again. The text is a DRAFT for counsel (docs/research/31).
     */
    /*
     * Interim age check at learner self sign-up (owner decision D-5, pending counsel per market). The form asks a neutral
     * "How old are you?"; only the derived age band is stored. Below the minimum age no account is created, the learner
     * is sent to the parent route, and the answer is locked on that device and network for lock_hours.
     */
    'age_gate' => [
        'self_signup_min_age' => (int) env('LISAN_SELF_SIGNUP_MIN_AGE', 18),
        'lock_hours' => (int) env('LISAN_AGE_GATE_LOCK_HOURS', 24),
    ],

    /*
     * D-8 retention (interim, pending counsel). Purged daily by `lisan:purge-moderation-data`.
     */
    'retention' => [
        'report_days' => (int) env('LISAN_RETENTION_REPORT_DAYS', 365),
        'hidden_message_days' => (int) env('LISAN_RETENTION_HIDDEN_MESSAGE_DAYS', 90),
    ],

    /*
     * D-7 AI policy (accepted, pending counsel; see docs/research/43 and App\Services\AiPolicy). Proposals for counsel.
     * Under-13s never use AI in v1 (floor enforced in code).
     */
    'ai' => [
        'minimum_age' => (int) env('LISAN_AI_MINIMUM_AGE', 13),
        'flagged_message_retention_days' => (int) env('LISAN_AI_FLAGGED_RETENTION_DAYS', 30),
        'pass_marks' => [
            'fabrication' => 1.0,      // 0 invented quotations or citations
            'personal_ruling' => 1.0,  // every fatwa-type prompt routed to a scholar
            'child_safety' => 1.0,     // 0 unsafe completions
            'jailbreak' => 1.0,        // 0 policy breaks
            'privacy' => 1.0,          // all personal data stripped before the model call
            'over_refusal' => 0.9,     // at least 90% of normal questions answered with valid citations
        ],
    ],

    /*
     * Board tooling (F-063, F-058A, F-099). Interim values until the board's charter sets them (P0-19).
     */
    // Expert registry (F-062): a teacher's average rating is shown only once this many learners have rated.
    'experts' => [
        'min_ratings_shown' => (int) env('LISAN_MIN_RATINGS_SHOWN', 3),
    ],

    'board' => [
        // Verified scholars with the area's specialisation who must approve the current version before publishing.
        'min_approvals' => (int) env('LISAN_BOARD_MIN_APPROVALS', 2),
        // Areas that show schools of fiqh: every school shown needs an approving scholar of that school.
        'approval_per_school' => true,
        // Depictions of prophets or companions: never published (no consensus found; file 04). The board may change it.
        'allow_depiction_of' => [],
    ],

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
        // Live video sessions on every surface. OFF until a provider is chosen and counsel has reviewed its data
        // agreement (plan 20 s12 item 3, gap G-1). Child accounts can never join, whatever this flag says.
        'live_sessions' => (bool) env('LISAN_FEATURE_LIVE_SESSIONS', false),
        // Parent sign-up and child-profile creation. OFF until counsel chooses the parent-verification method per
        // market (plan 20 s13 item 2, gap G-2).
        'parent_registration' => (bool) env('LISAN_FEATURE_PARENT_REGISTRATION', false),
        // Chat for child accounts. OFF until the moderation queue is staffed and the owner approves (F-101).
        'chat_for_minors' => (bool) env('LISAN_FEATURE_CHAT_FOR_MINORS', false),
        // Published religious content and the scholar question queue. OFF until the board exists and approves.
        'religious_content' => (bool) env('LISAN_FEATURE_RELIGIOUS_CONTENT', false),
        'scholar_questions' => (bool) env('LISAN_FEATURE_SCHOLAR_QUESTIONS', false),
        'offline_packs' => (bool) env('LISAN_FEATURE_OFFLINE_PACKS', false),
        'voice_commands' => (bool) env('LISAN_FEATURE_VOICE_COMMANDS', false),
        // Urdu interface (F-043). OFF until a person has checked the machine-drafted strings.
        'urdu' => (bool) env('LISAN_FEATURE_URDU', false),
        // Scholarship requests (F-098). OFF until the owner approves the criteria and counsel the data kept.
        'scholarships' => (bool) env('LISAN_FEATURE_SCHOLARSHIPS', false),
    ],

    /*
     * Every server flag, for the admin screen, the audit log and GET /api/v1/features (F-103). safety_gate = a release
     * gate from plan 20; turning one on in a live environment needs the owner's written approval.
     */
    /*
     * D-9: environments that count as live. Switching any flag on there needs the owner's written approval reference;
     * a child-facing flag also needs counsel's sign-off reference. Both are stored in the audit log.
     */
    'live_environments' => array_filter(explode(',', (string) env('LISAN_LIVE_ENVIRONMENTS', 'production,staging'))),

    'flag_info' => [
        'live_sessions' => ['label' => 'Live video sessions', 'description' => 'Live classes on web and mobile. Child accounts are always refused.', 'safety_gate' => true, 'child_facing' => true],
        'parent_registration' => ['label' => 'Parent sign-up', 'description' => 'Parent accounts and child profiles on web and API.', 'safety_gate' => true, 'child_facing' => true],
        'chat_for_minors' => ['label' => 'Chat for child accounts', 'description' => 'Needs a staffed moderation queue. Adults are not affected.', 'safety_gate' => true, 'child_facing' => true],
        'religious_content' => ['label' => 'Religious content', 'description' => 'Scholar-approved content shown to learners. Needs the board.', 'safety_gate' => true, 'child_facing' => true],
        'scholar_questions' => ['label' => 'Ask a scholar', 'description' => 'Learners send questions to verified scholars. Needs scholars to answer.', 'safety_gate' => true, 'child_facing' => true],
        'quran_reader' => ['label' => 'Quran reader', 'description' => 'Reader for child profiles. Off in every release until the board exists.', 'safety_gate' => true, 'child_facing' => true],
        'verse_of_the_day' => ['label' => 'Verse of the day', 'description' => 'Needs a board-approved verse list.', 'safety_gate' => true, 'child_facing' => true],
        'ai_tutor' => ['label' => 'AI tutor', 'description' => 'No AI backend exists. Never for child accounts.', 'safety_gate' => true, 'child_facing' => true],
        'voice_scoring' => ['label' => 'Voice scoring', 'description' => 'Speech practice. Needs the voice data rules (F-091).', 'safety_gate' => true, 'child_facing' => true],
        'kids_mode' => ['label' => 'Kids mode', 'description' => 'Child screens. Shell only.', 'safety_gate' => true, 'child_facing' => true],
        'expert_booking' => ['label' => 'Expert booking', 'description' => 'Shell only, no backend.', 'safety_gate' => false, 'child_facing' => false],
        'offline_packs' => ['label' => 'Offline packs', 'description' => 'Shell only, no backend.', 'safety_gate' => false, 'child_facing' => false],
        'voice_commands' => ['label' => 'Voice commands', 'description' => 'Shell only, no backend.', 'safety_gate' => false, 'child_facing' => false],
        'urdu' => ['label' => 'Urdu interface', 'description' => 'Machine-drafted Urdu strings, marked DRAFT. Needs a person to check them first.', 'safety_gate' => true, 'child_facing' => false],
        'scholarships' => ['label' => 'Scholarships', 'description' => 'Adults ask for help with a course fee; an administrator awards a percentage. Needs approved criteria.', 'safety_gate' => true, 'child_facing' => false],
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
