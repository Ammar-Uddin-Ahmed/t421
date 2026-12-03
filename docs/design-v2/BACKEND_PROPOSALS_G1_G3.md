# Backend proposals G1, G2, G3

Status: **proposal only. No migration, model, endpoint or seeder has been written or run.** Everything below is text for your review. After you approve (or change) it, I will write it and run migrations **locally only**.

Database is PostgreSQL (`DB_CONNECTION=pgsql`), so check constraints and `jsonb` are available. Everything is additive: new tables and new columns with defaults. No existing column, route or response field changes meaning. Existing clients keep working.

What these three unlock: the speaking lesson (mobile 03, web-3), the Home daily goal and path (mobile 02, web-2), and the Profile settings (mobile 10).

---

## G1. Phrase content (speaking lesson)

Today a lesson is a video URL plus one text block (`lessons.content_en/ar`). The design needs short spoken phrases, each with accent variants, a reviewer, optional word-by-word glosses and an optional grammar tip.

### Tables

```php
// lesson_phrases: one phrase in a lesson (the idea, independent of accent)
Schema::create('lesson_phrases', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
    $table->unsignedSmallInteger('sort')->default(0);
    $table->string('meaning_en');                 // "How much is this?"
    $table->string('meaning_ar')->nullable();     // only if the Arabic interface needs its own wording
    $table->text('tip_en')->nullable();           // optional grammar tip; never blocks progress
    $table->text('tip_ar')->nullable();
    // Quran lessons only: the text is read from quran_ayat, never copied here (decide after the Quran importer exists)
    $table->unsignedSmallInteger('quran_surah')->nullable();
    $table->unsignedSmallInteger('quran_ayah')->nullable();
    $table->timestamps();
    $table->index(['lesson_id', 'sort']);
});

// phrase_variants: the same phrase in one accent, with its reviewer
Schema::create('phrase_variants', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lesson_phrase_id')->constrained()->cascadeOnDelete();
    $table->foreignId('dialect_id')->constrained()->restrictOnDelete();   // uses the existing dialects table
    $table->string('text_ar');                    // "بكم هذا؟"
    $table->string('transliteration')->nullable();
    $table->string('audio_path')->nullable();     // stored file, served through a signed URL
    $table->string('status', 12)->default('draft');            // draft | in_review | published
    $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->string('reviewer_credential_en')->nullable();      // "native Gulf speaker"
    $table->string('reviewer_credential_ar')->nullable();
    $table->timestamp('reviewed_at')->nullable();
    $table->timestamps();
    $table->unique(['lesson_phrase_id', 'dialect_id']);
});
// Nothing can be published without a named reviewer. Enforced in the database, not only in the admin screen.
DB::statement("ALTER TABLE phrase_variants ADD CONSTRAINT phrase_variants_published_needs_reviewer
    CHECK (status <> 'published' OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");

// phrase_words: word-by-word glosses. These are authored lesson content and follow their variant's review.
Schema::create('phrase_words', function (Blueprint $table) {
    $table->id();
    $table->foreignId('phrase_variant_id')->constrained()->cascadeOnDelete();
    $table->unsignedSmallInteger('position');     // 1-based word position in the variant's text
    $table->string('text_ar')->nullable();        // null for Quran lessons: the word comes from quran_ayat
    $table->string('gloss_en');                   // "how much"
    $table->string('gloss_ar')->nullable();
    $table->timestamps();
    $table->unique(['phrase_variant_id', 'position']);
});

// who may review: a flag on the existing tutor profile (admins can always review)
Schema::table('tutor_profiles', function (Blueprint $table) {
    $table->boolean('is_content_reviewer')->default(false);   // "qualified teacher approved to review content"
});
```

### Rules
- **Nothing goes live unreviewed.** Learners only ever see `status = 'published'` variants, and the database refuses to publish one without a reviewer. Glosses are shown only with their variant, so they follow the same rule.
- **Who reviews:** an admin, or a tutor with `is_content_reviewer = true`. The reviewer is the account that clicks Publish; the name shown to learners is "First L." from that user, plus the credential text.
- **Seeders create drafts only.** A demo seeder may add sample phrases for the demo course, always as `draft`, so nothing appears to learners until a reviewer publishes it.
- **Authoring** happens in Filament (a Phrases relation manager on Lesson, with a Publish action limited to reviewers). I will show you that screen before building it.
- **Audio:** stored on a private disk, returned as a short-lived signed URL. No audio is generated or licensed by this proposal; `audio_path` stays empty until real recordings exist, and the app shows "no audio yet" instead of faking it.

### Endpoints (read-only for learners, all under `auth:sanctum`)

`GET /api/v1/lessons/{lesson}/phrases?dialect={code}`: allowed if the learner has an active enrollment in the lesson's course, or the lesson `is_preview`.

```json
{ "data": {
    "lesson_id": 12,
    "dialect": "saudi-gulf",
    "available_dialects": ["saudi-gulf", "egyptian", "levantine"],
    "phrases": [{
      "id": 31,
      "meaning": "How much is this?",
      "text_ar": "بكم هذا؟",
      "transliteration": "bikam haatha?",
      "audio_url": null,
      "tip": "In Gulf Arabic you can use كم alone for the price.",
      "reviewer": { "name": "Layla K.", "credential": "native Gulf speaker", "reviewed_at": "2026-12-01" },
      "words": [{ "position": 1, "text_ar": "بكم", "gloss": "how much" }]
    }] } }
```
If the chosen accent has no published variant for a phrase, that phrase falls back to the learner's other published accents in a fixed order and says which one it used; it never returns an unreviewed one.

`GET /api/v1/phrases/{phrase}/variants/{dialect:code}`: one variant, for "hear it in another accent". Same access rule.

The web lesson page reads the same service class directly (no extra HTTP call).

---

## G2. Daily goal and path

### Tables and columns

```php
Schema::table('student_profiles', function (Blueprint $table) {
    $table->unsignedTinyInteger('daily_goal')->default(3);   // phrases per day, 1 to 20
});

// one row per phrase a learner finished on a day (their local date), so the goal ring and the history are exact
Schema::create('phrase_progress', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('lesson_phrase_id')->constrained()->cascadeOnDelete();
    $table->date('completed_on');                              // in the learner's timezone
    $table->string('mode', 10)->default('listen');             // listen | speak (speak only when voice_scoring is on)
    $table->unsignedTinyInteger('score_percent')->nullable(); // reserved for speech scoring (Later); always null now
    $table->timestamp('completed_at')->useCurrent();
    $table->unique(['user_id', 'lesson_phrase_id', 'completed_on']);
    $table->index(['user_id', 'completed_on']);
});
```

### Endpoints
- `POST /api/v1/phrases/{phrase}/complete` with `{ "mode": "listen" }`: records the phrase for today (idempotent per day), counts the day as active for the streak, returns the updated goal and summary. With `voice_scoring` off, "complete" means the learner listened and read it (decision 5). Access rule as in G1.
- `GET /api/v1/me/progress` gains `daily_goal: { "target": 3, "done": 2, "remaining": 1, "date": "2026-12-04" }`. Existing fields do not change.
- The goal number is set through the settings endpoint in G3.

### Path (no new schema)
The path on Home is computed from what exists: modules are units, lessons are steps, and `lesson_progress` says which are done. New read endpoint `GET /api/v1/enrollments/{enrollment}/path` returns each unit as `complete`, `now` or `locked`, and each step's state. Rule I propose: the first incomplete step is `now`; later steps are `locked` while `lisan.learning.sequential_unlock` is true (default true; one config switch to turn it off).

### Points for phrases
Today lessons give 10 points and quizzes 20. The design shows "+10" on a spoken phrase, but listening is not speaking. I propose `lisan.gamification.phrase_points` defaults to **0** (no points for listening), and you raise it when voice scoring ships. Points stay one-time per phrase through the existing unique ledger key.

---

## G3. Settings and streak grace days

### Columns and table

```php
Schema::table('student_profiles', function (Blueprint $table) {
    $table->boolean('quiet_mode')->default(false);             // no confetti, praise or streak reminders
    $table->boolean('grace_days_enabled')->default(true);
    $table->string('teacher_gender_preference', 10)->default('any');   // any | women | men
});
// leaderboard opt-out already exists (student_profiles.show_on_leaderboard)

Schema::create('streak_grace_uses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->date('used_on');                                    // the missed day the grace day covered
    $table->timestamp('created_at')->useCurrent();
    $table->unique(['user_id', 'used_on']);
});
```

### Grace-day rule (change to `GamificationService::recordActivity` and `summary`)
- Allowance: `lisan.gamification.grace_days_per_week` = 2, counted Monday to Sunday in the learner's timezone.
- When a learner returns after missing days: if the number of missed days is no more than their unused grace this week (and `grace_days_enabled`), one `streak_grace_uses` row is written per missed day and the streak continues. Otherwise the streak restarts at 1, as today.
- `summary()` treats a streak as alive while the gap can still be covered. A new `week` array lists the last seven days as `done`, `grace`, `today` or `future`, which is exactly what the streak-week component draws. Grace days are spent automatically (nothing to tap), matching "Thursday used a grace day, so your streak is safe."

### Endpoint
`PATCH /api/v1/me/settings`, validated:

```php
'quiet_mode' => ['sometimes', 'boolean'],
'grace_days_enabled' => ['sometimes', 'boolean'],
'teacher_gender_preference' => ['sometimes', Rule::in(['any', 'women', 'men'])],
'daily_goal' => ['sometimes', 'integer', 'between:1,20'],
```
`GET /me` and `PATCH /me` responses add these four fields under `profile`. The existing `PATCH /me` is untouched (it keeps `show_on_leaderboard`). The web Account page gets the same four fields.

### Notes
- **Quiet mode** is a flag the clients obey (no confetti, praise or reminder UI). The server sends no push notifications or reminder emails today, so there is nothing to suppress server-side yet; the flag is stored so that any future reminder job must check it.
- **Teacher gender preference** is sensitive. It is stored only on the learner's own profile, is never returned to other users or shown to teachers, and is only used to filter live-session and expert lists. The filter needs a gender field on teacher profiles; that belongs to G6 and is **not** part of this proposal.
- **Not included (G7):** friend-request and contest switches for under-13s, because they depend on parent accounts and consent.

---

## Supporting piece: feature flags
`voice_scoring`, `ai_tutor`, `expert_booking`, `kids_mode` and the others the brief calls Later must be off by default. Proposal: `config/lisan.php` gets `'features' => [... all false]`, readable from the environment, and a public `GET /api/v1/config` returns them so the app and the web agree. No table.

---

## Order, tests, local run

1. Migrations (three files, dated after `2026_12_02_100000`): G1 tables, G2 columns and table, G3 columns and table. Each has a `down()`.
2. Models and relations; services (`PhraseService`, extending `GamificationService`); form requests; API resources; routes.
3. Filament phrase editor with the reviewer Publish action (shown to you first).
4. Tests (PHPUnit feature tests): published-only visibility; the database refuses to publish without a reviewer; enrollment and preview access rules; accent fallback never returns a draft; daily goal counts one phrase once per day and respects the learner's timezone; path states; grace-day cases (covered gap, uncovered gap, week boundary, disabled); settings validation; response shapes unchanged for existing endpoints.
5. `php artisan migrate` on the local database only; no seeding of live content.

## Decisions I need from you
- **A. Locking:** is "later steps are locked until the current one is done" the right rule (config switch to turn it off)?
- **B. Phrase points:** 0 until voice scoring ships, or a small number now?
- **C. Grace days:** 2 per week, spent automatically. OK?
- **D. Reviewer role:** a flag on tutor profiles plus admins. Do you want a separate "content reviewer" role instead?
- **E. Reviewer credential:** free text per variant ("native Gulf speaker"), or a controlled list?
- **F. Quran phrases:** keep the `quran_surah` / `quran_ayah` columns now, or add them only after the Quran importer exists? (I recommend after.)
- **G. Feature flags endpoint:** server-driven `GET /api/v1/config`, or a build-time flag in each app?
