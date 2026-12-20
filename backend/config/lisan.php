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

    // F-043: Urdu strings are machine-drafted and waiting for a native review (docs/i18n/urdu-review.csv).
    'locales' => ['en', 'ar', 'ur'],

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
        // The Qaida lesson player's lessons, shared with the mobile app: always shared/qaida/lessons.json, never a fallback.
        // If the file is missing, the player and kids/qaida/sync fail loudly, and the deploy check (npm run build) stops first.
        'qaida_lessons' => base_path('../shared/qaida/lessons.json'),
        // The new Qaida lesson player (website and mobile). Set only here, not in the admin flags, so the deploy check
        // can refuse to build when it is on and the audio of the enabled stages is not real and scholar-reviewed.
        'qaida_player_v2' => (bool) env('LISAN_QAIDA_PLAYER_V2', false),
        // Child-only routing: a child account sees only the Qaida lesson player (web and mobile), and the player's grown-ups
        // gate is the only way out. Takes effect only while qaida_player_v2 is also on. Turning it off restores today's routing.
        'qaida_child_only' => (bool) env('LISAN_QAIDA_CHILD_ONLY', false),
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

        /*
         * AI tutor service (F-060, F-037, F-093). Anthropic Claude Messages API over Laravel's Http client; the client is
         * App\Services\Ai\AiClient, bound in App\Providers\AiServiceProvider. driver "fake" answers from code with no
         * network call and works only in local, testing and e2e environments. driver "claude_code" runs the `claude`
         * command with this computer's login instead of an API key, and works only in the local environment.
         */
        'driver' => env('LISAN_AI_DRIVER', 'anthropic'),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'cli_command' => env('LISAN_AI_CLI_COMMAND', 'claude'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
        'api_version' => '2026-10-21',
        'model' => env('LISAN_AI_MODEL', 'claude-opus-5-5'),
        // Input and output safety classifier: the cheaper model.
        'moderation_model' => env('LISAN_AI_MODERATION_MODEL', 'claude-haiku-5-5'),
        // On a safety decline the API re-runs the request on a fallback model (models that support it only).
        'refusal_fallback' => (bool) env('LISAN_AI_REFUSAL_FALLBACK', true),
        'timeout_seconds' => (int) env('LISAN_AI_TIMEOUT', 60),
        // Replies are written by the queued job App\Jobs\ProcessAiTutorMessage (null = the connection's default queue).
        // A reply still pending after pending_expiry_seconds (no worker running, or the worker died) becomes the
        // "unavailable" refusal, so the learner can send again. Keep it above the job timeout (3 x timeout_seconds + 30).
        'queue' => env('LISAN_AI_QUEUE'),
        'pending_expiry_seconds' => (int) env('LISAN_AI_PENDING_EXPIRY', 300),
        // Per purpose: effort (output_config.effort) and max_tokens.
        'purposes' => [
            'tutor' => ['effort' => env('LISAN_AI_TUTOR_EFFORT', 'medium'), 'max_tokens' => 16000],
            'roleplay' => ['effort' => env('LISAN_AI_ROLEPLAY_EFFORT', 'low'), 'max_tokens' => 4000],
            'moderation' => ['effort' => 'low', 'max_tokens' => 2000],
            // Drafts are long (lesson, story, quiz in up to three languages): more tokens and a longer wait than a chat answer.
            // Keep timeout_seconds under the queue's retry_after (300).
            'drafting' => ['effort' => env('LISAN_AI_DRAFTING_EFFORT', 'high'), 'max_tokens' => 32000, 'timeout_seconds' => 240],
            // One picture of a story scene, tried at most twice in a job: keep 2 x timeout_seconds under retry_after too.
            'illustration' => ['effort' => env('LISAN_AI_ILLUSTRATION_EFFORT', 'medium'), 'max_tokens' => 20000, 'timeout_seconds' => 130],
        ],
        // Per-user limits on messages sent to the AI tutor.
        'rate_limit' => [
            'per_minute' => (int) env('LISAN_AI_PER_MINUTE', 6),
            'per_day' => (int) env('LISAN_AI_PER_DAY', 100),
        ],
        // "Draft with AI" (F-063): readability limits for children's drafts (English), checked by ContentDraftChecker.
        'drafting' => [
            'kids_words_per_sentence' => 16,
            'kids_letters_per_word' => 5.5,
        ],
        // Source retrieval from published board content: at most max_sources items, each scoring at least min_score.
        'retrieval' => [
            'max_sources' => 5,
            'min_score' => 3,
        ],
        // Earlier turns sent with each request, and the longest answer shown.
        'history_messages' => 6,
        'max_answer_chars' => 4000,
        // D-8 pattern (interim, pending counsel): decision logs (no message text) and conversations a user keeps.
        'decision_log_retention_days' => (int) env('LISAN_AI_DECISION_LOG_RETENTION_DAYS', 365),
        'conversation_retention_days' => (int) env('LISAN_AI_CONVERSATION_RETENTION_DAYS', 365),
    ],

    /*
     * Speech and voice (F-016, F-017, F-018, F-020, F-022, F-036, F-065, F-116) and voice data handling (F-091, release
     * gate). Speech-to-text is OpenAI Whisper over HTTPS (App\Services\Speech\WhisperSpeechToText); tests and the e2e run
     * use the fake driver and never call the network. These defaults ARE the F-091 decision:
     * - recordings live on the private disk, encrypted at rest, and are purged after retention_days by
     *   `lisan:purge-voice-recordings` (daily); the learner can delete any recording at any time;
     * - nothing is sent to the speech service unless the learner opted in (adults);
     * - child accounts: a recording needs a parent's consent recorded for that account (voice_consents) and goes to the
     *   teacher only; it is never sent to the third-party speech service unless child_third_party_transcription is
     *   switched on AND the parent's consent explicitly covers transcription. Neither exists today, so children get
     *   on-device practice only (repeat-after playback that never leaves the device);
     * - "recitation accuracy" is word accuracy and pace from the transcript. It is NOT tajweed scoring: tajweed is
     *   scored by the teacher in the inbox.
     */
    'speech' => [
        'driver' => env('LISAN_SPEECH_DRIVER', in_array(env('APP_ENV'), ['testing', 'e2e'], true) ? 'fake' : 'whisper'),
        'openai_api_key' => env('OPENAI_API_KEY'),
        'openai_base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'model' => env('LISAN_SPEECH_MODEL', 'whisper-1'),
        'timeout_seconds' => (int) env('LISAN_SPEECH_TIMEOUT', 30),
        'disk' => env('LISAN_VOICE_DISK', 'local'),
        'encrypt_at_rest' => true,
        'retention_days' => (int) env('LISAN_VOICE_RETENTION_DAYS', 90),
        'max_upload_kb' => (int) env('LISAN_VOICE_MAX_UPLOAD_KB', 10240),
        'max_ayat_per_recording' => 10,
        'child_third_party_transcription' => (bool) env('LISAN_SPEECH_CHILD_TRANSCRIPTION', false),
    ],

    /*
     * Board tooling (F-063, F-058A, F-099). Interim values until the board's charter sets them (P0-19).
     */
    'board' => [
        // Verified scholars with the area's specialisation who must approve the current version before publishing.
        'min_approvals' => (int) env('LISAN_BOARD_MIN_APPROVALS', 2),
        // Areas that show schools of fiqh: every school shown needs an approving scholar of that school.
        'approval_per_school' => true,
        // Depictions of prophets or companions: never published (no consensus found; file 04). The board may change it.
        'allow_depiction_of' => [],
        // Publish an item automatically once its current version has every approval it needs (every publishing rule is
        // still checked). Off: an admin clicks Publish.
        'auto_publish' => (bool) env('LISAN_BOARD_AUTO_PUBLISH', false),
    ],

    'consent' => [
        'version' => env('LISAN_CONSENT_VERSION', '2026-12-draft-1'),
    ],

    // Verse of the day translations: the QuranEnc edition code per language (for example quranenc-english_saheeh).
    // Empty means the first board-approved, imported translation in that language. Nothing shows until one is imported.
    'verse_translations' => [
        'en' => env('LISAN_VERSE_TRANSLATION_EN'),
        'ur' => env('LISAN_VERSE_TRANSLATION_UR'),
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
        // A parent opens kids mode for a child profile they gave consent for; leaving needs the parent's password.
        // OFF until counsel approves child sign-in through the parent (plan 20 s13 item 2, gap G-2).
        'kids_handover' => (bool) env('LISAN_FEATURE_KIDS_HANDOVER', false),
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
        // Quran app study tools. Each also needs quran_reader. OFF in every release (owner decision 6).
        'tajweed_colours' => (bool) env('LISAN_FEATURE_TAJWEED_COLOURS', false),
        'hifz_tools' => (bool) env('LISAN_FEATURE_HIFZ_TOOLS', false),
        'qaida' => (bool) env('LISAN_FEATURE_QAIDA', false),
        'duas_adhkar' => (bool) env('LISAN_FEATURE_DUAS_ADHKAR', false),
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
        'ai_tutor' => ['label' => 'AI tutor', 'description' => 'Source-grounded AI teacher and Arabic roleplay (Anthropic Claude) with input and output moderation. Needs ANTHROPIC_API_KEY. Never for child accounts.', 'safety_gate' => true, 'child_facing' => true],
        'voice_scoring' => ['label' => 'Voice practice', 'description' => 'Record and check recitation and phrases, teacher inbox (F-016, F-017, F-036). Audio goes to OpenAI Whisper only for adults who opt in; children never.', 'safety_gate' => true, 'child_facing' => true],
        'kids_mode' => ['label' => 'Kids mode', 'description' => 'The kids home and the one-verse kid reader for child accounts (F-117, F-010).', 'safety_gate' => true, 'child_facing' => true],
        'kids_handover' => ['label' => 'Kids mode from the parent', 'description' => 'A parent with active consent opens kids mode for a child profile on their device; leaving needs the parent\'s password. Needs kids_mode.', 'safety_gate' => true, 'child_facing' => true],
        'expert_booking' => ['label' => 'Expert booking', 'description' => 'Adults request a free one-to-one time a teacher offers; the teacher confirms or declines (F-110).', 'safety_gate' => false, 'child_facing' => false],
        'offline_packs' => ['label' => 'Offline packs', 'description' => 'Course text and reviewed phrases saved in the apps, with progress synced later (F-096).', 'safety_gate' => false, 'child_facing' => false],
        'voice_commands' => ['label' => 'Voice commands and voice search', 'description' => 'Spoken commands and verse search by voice (F-065, F-022). Audio goes to OpenAI Whisper; adults who opt in only.', 'safety_gate' => true, 'child_facing' => false],
        'tajweed_colours' => ['label' => 'Tajweed colours', 'description' => 'Colour-coded tajweed (F-004). Shown only from an approved annotation source or a board-approved rule engine version.', 'safety_gate' => true, 'child_facing' => true],
        'hifz_tools' => ['label' => 'Memorisation tools', 'description' => 'Hidden-verse and random-start tests and the per-surah memorisation tracker (F-019, F-021). Needs quran_reader.', 'safety_gate' => true, 'child_facing' => true],
        'qaida' => ['label' => 'Qaida, makharij and tajweed course', 'description' => 'Letters, articulation points and the tajweed course outline (F-013, F-014, F-015). Needs quran_reader.', 'safety_gate' => true, 'child_facing' => true],
        'duas_adhkar' => ['label' => 'Duas and adhkar', 'description' => 'Scholar-approved duas and adhkar (F-023). Needs quran_reader and published board content.', 'safety_gate' => true, 'child_facing' => true],
    ],

    /*
     * Optional ffmpeg (path to the program). When set, tutor Qaida recordings are checked for silence and converted to
     * mp3, which every phone plays (browsers record webm, which iPhones may not play). Unset: clips are kept as recorded.
     */
    'ffmpeg' => env('LISAN_FFMPEG'),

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

    /*
     * Tutor payouts ledger. TEST MODE ONLY: amounts are calculated and tracked, no money moves. The share is a placeholder
     * until the owner sets the real revenue share; a payout provider needs the owner's and counsel's approval.
     */
    /* F-072 curriculum boards an institution can follow. Course codes per board are entered by staff (F-075). */
    'curriculum_boards' => [
        'moe_sa' => 'Saudi Ministry of Education',
        'moe_ae' => 'UAE Ministry of Education',
        'ib' => 'International Baccalaureate',
        'cambridge' => 'Cambridge International',
        'actfl' => 'ACTFL (United States)',
        'cefr' => 'CEFR (Europe)',
        'other' => 'Other',
    ],

    'payouts' => [
        'tutor_share_percent' => (float) env('LISAN_TUTOR_SHARE_PERCENT', 70),
        'mode' => 'test',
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
