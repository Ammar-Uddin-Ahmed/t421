# 33 - Our own apps: evidence-based feature inventory (P0-02, P0-06)

Date: 2026-12-09. Source: read-only review of `c:\laragon\www\t421` (branch research-islamic-learning-blueprint; app code identical to design-v4-nusuk a161018). Nothing was run: no artisan, composer, npm, tests, migrations or servers. Tests were read, not executed, so "Built" means a code path exists AND a test or seed covers it; it does not mean a passing run.

Paths are relative to `backend/` (B) or `mobile/` (M) unless shown in full. Surfaces: AW = Arabic web, QW = Quran web, AM = Arabic mobile (APP_VARIANT=pro), QM = Quran mobile (APP_VARIANT=quran).

Design direction (owner, 7 Dec): approved emerald Home, light mode only. See section 5 for the dark-mode footprint.


**Verification run (2026-12-09, item 6 of the owner's decisions).** `php artisan test` ran the backend suite on the in-memory SQLite test database (set in `phpunit.xml`; the Postgres dev database was not touched): **192 tests (176 test methods; the data provider in `AdminPanelTest` adds the rest), 191 passed, 1 skipped, 0 failed, 996 assertions, about 48 s.** The skipped test is `PhraseContentTest` line 368, the PostgreSQL CHECK constraint on publishing phrases. Mobile: `tsc --noEmit` passed and `expo export` built Android and web bundles for both apps (APP_VARIANT=pro: Lisan Pro, `academy.lisan.pro`; APP_VARIANT=quran: Lisan Quran, `academy.lisan.quran`) with no errors. There are no mobile tests and no app was opened on a device or emulator.

Labels on every Built row: **Verified (tests pass)** = a backend test named in the row passed in this run (for rows that also have a mobile screen, the screen itself is Code only). **Code only (not run)** = no test covers it; the code exists and, for mobile, compiles.

---

## 1. Surface map: what differs between Arabic and Quran today

### 1.1 Web: there are not two web apps

There is ONE Laravel site with one login, one dashboard, one navigation and one database. "Arabic web" and "Quran web" are only two track pages and the courses filed under them. Evidence: `B/routes/web.php:104-106` (`/`, `/tracks/{track:slug}`, `/courses/{course:slug}`); `B/database/seeders/DemoSeeder.php:84-100` creates `Track::PRO` (slug `professionals`) and `Track::QURAN` (slug `quran`); `B/app/Models/Track.php:14-16,47-50`. The Pro track code is `pro`, its URL slug is `professionals`, its display name is "Lisan Pro"; the Quran track is "Lisan Quran".

What differs by track on web (all of it is a conditional on `$track->isQuran()` / `code === Track::QURAN`):

| Aspect | Arabic (pro) | Quran | Evidence |
|---|---|---|---|
| Accent colour | teal (`--teal`) | emerald (`--em`) | `B/resources/views/components/course-card.blade.php:3-9,29`; `courses/show.blade.php:2-4,33,46,91`; `tracks/show.blade.php:2-4`; `learn/show.blade.php:2-7`; `learn/lesson.blade.php:2,12,61`; `learn/quiz.blade.php:2,42,60`; `checkout/show.blade.php:2,67`; `dashboard.blade.php:56-93`; `home.blade.php:68-72,149-159` |
| Logo star / badge | teal star, briefcase icon on chip | emerald star, moon icon, gold dot | `components/track-badge.blade.php:2-5`; `components/logo-mark.blade.php:3,10` (note: `logo-mark` uses indigo `#3346A8` for variant `pro`, the seeded `tracks.color` is also `#3346A8` (DemoSeeder:85), while the mobile palette and web chips use teal for Pro: an inconsistency, see section 7) |
| Arabic title font | normal | `quran-text` class on course card Arabic title | `course-card.blade.php:9` |
| Lesson page extra | none | A HARD-CODED Bismillah with four word chips and English glosses is printed on every Quran-track lesson page (not from the Tanzil data, not per lesson) | `B/resources/views/learn/lesson.blade.php:25-31` |
| Cross-sell copy | "Want to understand the Quran too?" | "Looking for Arabic for work instead?" | `tracks/show.blade.php:50-53` |
| Content | 3 seeded Arabic-for-work courses | 3 seeded Quranic-Arabic courses | section 3 |

Shared (identical for both): navigation and footer (`components/layouts/app.blade.php:38,144` link to both tracks in one header), registration (a track-picker step: `auth/register.blade.php:25-27`), login, dashboard (`dashboard.blade.php`), account, checkout, learn pages, quizzes, leaderboard, chat, invoices, credits page, language switch, and the three panels. Verse of the day appears on the shared home page and dashboard regardless of track (`B/app/Http/Controllers/Web/CatalogController.php:15-23`, `DashboardController.php:16,56`).

### 1.2 Mobile: one Expo codebase, two build variants

`M/app.config.js:3-24`: `APP_VARIANT=pro|quran` changes only name (`Lisan Pro` / `Lisan Quran`), slug, scheme (`lisanpro` / `lisanquran`), bundle id / package (`academy.lisan.pro` / `academy.lisan.quran`), the Android adaptive-icon background colour (`#3A5A50` / `#187A56`) and `extra.lockedTrack`. Unset gives one combined app (`academy.lisan.app`, `M/app.json:13`). `M/src/lib/variant.ts:5-7` exposes `LOCKED_TRACK`. Launch scripts exist only for dev (`M/package.json:58-59`, `M/scripts/variant.cjs`); no `eas.json` and no per-variant icon, splash or store assets exist (both variants use the same `M/assets/images/*`).

Everything `LOCKED_TRACK` actually changes (complete list from grep of `LOCKED_TRACK` in `M/src`):

| File:line | Effect |
|---|---|
| `M/src/app/(auth)/welcome.tsx:27,41,46` | track pre-set; onboarding skips the track-choice step |
| `M/src/app/courses.tsx:29,38,71` | Courses screen fixed to the locked track; track segmented control hidden |
| `M/src/app/(tabs)/profile.tsx:265` | track picker in Me hidden |
| `M/src/app/(tabs)/index.tsx:115` | AM only (`'pro'`): the "Quran" tile on Home is replaced by an empty spacer |
| `M/src/app/(tabs)/index.tsx:277-280` | quick-links strip: AM shows "Speaking", QM shows "Quran" (opens Courses filtered to quran) |
| `M/src/app/(tabs)/index.tsx:188` | `QuranShortcut` card (to Courses?track=quran) shown only in the combined app, hidden in both variants |

Not locked by the variant (so identical in AM and QM): all six tabs (Home, Live, Speak, Ranks, Me, plus Courses/Chat routes), lesson and quiz screens, chat, checkout, i18n, theme. Colour: the app chrome is the same emerald/teal palette; `trackPalette()` (`M/src/theme/palette.ts:100-106`) colours per course by the course's own track (a Pro-variant app can still show emerald on a Quran course), not by the build variant. The backend does not enforce the lock: `GET /api/v1/courses` filters by `?track=` only if the client sends it (`B/app/Http/Controllers/Api/V1/CatalogController.php:34`), and orders can be placed for any course by any logged-in student.

Honest summary: AM and QM differ by name, id, accent colour of the store icon, hidden track picker/segment, and one tile. They are not product-differentiated. There is NO Quran reader screen (`quran_reader` flag is declared, `M/src/lib/features.ts:15,34`, but no route and no use anywhere: grep of `M/src` finds only the declaration), and the mobile API client has no Quran endpoint (no `quran` in `M/src/api/endpoints.ts`). The comment on `QuranShortcut` ("waits for the Tanzil import", index.tsx:247) is stale: the importer and API exist in the backend.

---

## 2. Feature inventory

Status key: **Built** (code path + a test or seed covers it) / **Partial** / **Shell** (UI behind an off flag, no backend) / **Seed-demo** (only demo content) / **Not found**. "Shared" = one implementation serving all surfaces. Requirement column uses the owner's brief sections.

### 2.1 Accounts, roles, auth

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-001 | Student registration (web) with track and learner-type steps; email + password (min 8); no DOB, no guardian field, no email verification | `B/routes/web.php:114-115`; `Web/AuthController.php:61,76`; `auth/register.blade.php:6-27` | AW QW | Built · **Verified (tests pass)** | `tests/Feature/PortalPagesTest.php` (`web_registration_creates_student_with_profile`) | 8, 5.8 |
| O-002 | Student registration + token (API), throttled 10/min | `B/routes/api.php:19`; `Api/V1/AuthController.php:20-50` | AM QM | Built · **Verified (tests pass)** | `tests/Feature/LearningApiTest.php` (`learner_can_register_and_receive_token`) | 8 |
| O-003 | Login web / API; API rejects staff accounts, inactive users | `routes/web.php:112-113`; `api.php:20`; `Api/V1/AuthController.php:52-70` | all | Built · **Verified (tests pass)** | `PanelAccessTest` (`mobile_api_login_rejects_admins_and_tutors`, `student_portal_login_*`) | 6 |
| O-004 | Sanctum personal access tokens, never expire (`'expiration' => null`), logout deletes current token | `B/config/sanctum.php:53`; `Api/V1/AuthController.php:72-77` | AM QM | Built · **Verified (tests pass)** | `LearningApiTest` | 8 |
| O-005 | Roles: student, tutor, admin only (enum). No parent, scholar/reviewer, school, board roles | `B/app/Enums/UserRole.php:10-12` | shared | Built (3 roles) · **Verified (tests pass)** | `PanelAccessTest` | 4, 5.3, 6 |
| O-006 | Role-gated panels via `canAccessPanel`; students see a "switch account" page; staff locked out of student web/API | `B/app/Models/User.php:48-59`; `Middleware/EnsureRole.php` | shared | Built · **Verified (tests pass)** | `PanelAccessTest` (13 tests) | 6 |
| O-007 | Learner type (professional / child / general) self-selected, stored, shown in profile; changes nothing else in code | `B/app/Enums/LearnerType.php`; `StudentProfile.php:17`; `UserResource.php:26`; `M/src/app/(auth)/welcome.tsx:129`, `(tabs)/profile.tsx:25` | all | Partial (label only) | `grep LearnerType` (no behavioural branch found); seed: Fatima Malik as Child (`DemoSeeder.php:134-150`) | 8, 5.8 |
| O-008 | Password reset / forgot password / email verification | none | none | Not found | no route in `routes/web.php`, `routes/api.php`; `User` does not implement MustVerifyEmail | 8 |
| O-009 | Account page: name, phone, locale, timezone, learner type, preferred track, dialect, company/VAT, leaderboard opt-out, quiet mode, grace days, teacher-gender preference, daily goal | `B/routes/web.php:156-157`; `Web/AccountController.php:49-62`; `account/show.blade.php` | AW QW | Built · **Verified (tests pass)** | `StreakGraceAndSettingsTest`, `PortalPagesTest` | 5.7, 5.5 |
| O-010 | Profile + settings API (`PATCH me`, `PATCH me/settings`) | `api.php:30-32`; `Api/V1/AuthController.php:84-128` | AM QM | Built · **Verified (tests pass)** | `StreakGraceAndSettingsTest` | 5.5 |
| O-011 | Language switch (en, ar) web `/lang/{locale}`; per-user `locale` | `routes/web.php:108`; `Middleware/SetLocale.php` | AW QW | Built · **Verified (tests pass)** | `PortalPagesTest` (`public_pages_render_in_english_and_arabic`) | 5.7 |

### 2.2 Catalogue, learning (LMS) and content

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-012 | Tracks (pro, quran) with localised name; public list | `B/app/Models/Track.php`; `api.php:23`; `Web/CatalogController.php` | all | Built · **Verified (tests pass)** | `LearningApiTest` (`catalog_is_filtered_by_track`) | 5.4 |
| O-013 | Course catalogue with filters (track, level, dialect, audience, search) and detail by slug | `api.php:24-25`; `Api/V1/CatalogController.php:22-40`; `routes/web.php:105-106`; `M/src/app/courses.tsx`, `course/[slug].tsx` | all | Seed-demo (code Built; content demo) · **Verified (tests pass)** | `LearningApiTest` (`course_detail_is_localised_by_accept_language`); DemoSeeder | 5.4 |
| O-014 | Course > module > lesson > material structure, price, level, audience (adults/kids/all), duration weeks, outcomes | `B/database/migrations/2026_11_29_170000_create_catalog_tables.php:60-120`; `Models/Course*.php`, `Lesson.php` | shared | Built · **Code only (not run)** | DemoSeeder; Filament Course/Lesson resources | 5.4 |
| O-015 | Lesson page with optional `video_url` iframe (any URL, no allow-list) or a placeholder "Lesson video" tile; text content | `B/resources/views/learn/lesson.blade.php:12-24`; migration `..170000_create_catalog_tables.php:100` | AW QW | Partial (no video in seed) | seed has no `video_url` | 5.4 |
| O-016 | Cohorts: capacity, weekly day/time, timezone, tutor, status; open cohorts listed per course | `...170100_create_cohort_learning_tables.php`; `Models/Cohort.php`; `Filament/Resources/Cohorts` | shared | Built · **Verified (tests pass)** | DemoSeeder (12 cohorts); `AdminPanelTest` | 5.4 |
| O-017 | Enrolment after payment; enrolment status; progress percent | `Services/EnrollmentService.php`; `Web/LearnController.php`; `api.php:42-45` | all | Built · **Verified (tests pass)** | `PaymentFlowTest` (`captured_webhook_enrolls_learner...`), `LearningApiTest` | 5.4 |
| O-018 | Lesson completion (web + API), one-time points; no server-side lock enforcement | `routes/web.php:143`; `api.php:45`; `LearnController::complete` | all | Built · **Verified (tests pass)** | `LearningApiTest` (`enrolled_learner_can_complete_lessons...`) | 5.4 |
| O-019 | Learning path with states complete / now / locked / open; sequential unlock is a READ-side rule only (`LISAN_SEQUENTIAL_UNLOCK`, default true) | `B/app/Services/LearningPathService.php:19-33`; `config/lisan.php:29-32`; `api.php:44`; `docs/design-v2/PROGRESS.md:101` | AM QM (web "my course" view) | Built · **Verified (tests pass)** | `tests/Feature/LearningGoalAndPathTest.php` (11 tests) | 5.4, 5.5 |
| O-020 | Quizzes: multiple choice with bilingual questions, attempts, pass mark, points reward, throttled 30/min; web + API | `api.php:48-49`; `routes/web.php:145-146`; `Services/QuizService.php:17`; `...170200`/`learning_engine_tables.php:40-76` | all | Built (2 demo quizzes) · **Verified (tests pass)** | `GamificationApiTest`, `WebGamificationTest` | 5.4, 5.5 |
| O-021 | Quiz authoring in admin (questions, options, correct answer, points) | `B/app/Filament/Resources/Quizzes/QuizResource.php:82` | admin | Built · **Verified (tests pass)** | `LearningEngineAdminTest` (3 tests) | 5.4 |
| O-022 | Course materials (pdf/link/video/audio rows) | migration `..170000:112`; `Models/CourseMaterial.php` | AW QW | Seed-demo (example.com URLs) | DemoSeeder:222-223 | 5.4 |
| O-023 | Certificates: table + model exist; no issuing code, no PDF, no route (`Certificate` referenced only by `Enrollment` relation) | `...170200_create_commerce_tables.php:128-135`; `Models/Certificate.php` | none | Not found (schema stub only) | `docs/README.md:50` ("PDF generation is not built") | 5.4 |
| O-024 | Assignments, homework, manual grading, exams, transcripts, classrooms, academic year, prerequisites | none | none | Not found | no table, model or route | 5.4 |
| O-025 | Attendance records for live sessions (one row per learner, joined_at; left_at column never written) | `...170100:73-80`; `Models/SessionAttendance.php`; `LiveSessionService.php:94-97` | shared | Partial | `LearningApiTest` (`live_session_join_window`) | 5.4, 5.6 |
| O-026 | Curriculum configuration per country/school; LMS standards (LTI, OneRoster, QTI, xAPI, SCORM) | none | none | Not found | no code | 5.4 |

### 2.3 Speaking phrases, dialects, voice

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-027 | Dialects table (9 seeded), active list API, learner preference, course tagging | `...learning_engine_tables.php:15-27`; `api.php:26`; `Models/Dialect.php`; `DialectSeeder.php` | all | Built · **Code only (not run)** | DemoSeeder / `DialectSeeder` | 5.7 |
| O-028 | Accent picker in onboarding (mobile) saved then written as `dialect_id` | `M/src/lib/accentPref.ts`; `(auth)/welcome.tsx` | AM QM | Built (no test; code read) · **Code only (not run)** | `M/src/lib/accentPref.ts` | 5.7 |
| O-029 | Lesson phrases with dialect variants, per-word glosses, transliteration, `audio_path` column (never populated), publish gate enforced by a PostgreSQL CHECK (published requires reviewer and date); reviewer credential text | `...create_phrase_content_tables.php:16-61`; `Services/PhraseService.php:56-115`; `Models/PhraseVariant.php` | shared | Built (code); content Seed-demo · **Verified (tests pass)**, except the PostgreSQL CHECK on publishing, whose test is skipped on the SQLite test database (Code only) | `PhraseContentTest` (15 tests), `PhraseContentAdminTest` (4) | 5.7, 6 |
| O-030 | Phrase API: published/reviewed only; variant by dialect | `api.php:51-53`; `Api/V1/PhraseController.php` | AM QM (+ web practice section) | Built · **Verified (tests pass)** | `PhraseContentTest` | 5.7, 6 |
| O-031 | Listen-and-read phrase practice: web section on lesson page, mobile screen | `B/resources/views/components/learn/phrase-practice.blade.php`; `M/src/app/practice/[lessonId].tsx`; `M/src/components/PhraseParts.tsx` | AW QW AM QM | Built; no audio playback (PROGRESS.md:96) · **Verified (tests pass)** | `LessonPhrasePracticeTest` (5), `DashboardCardsAndPhraseCompletionTest` | 5.7 |
| O-032 | Phrase completion tracking (`phrase_progress`), phrase points default 0 | `routes/web.php:144`; `api.php:53`; `PhraseService.php:26`; `config/lisan.php:25` | all | Built · **Verified (tests pass)** | `DashboardCardsAndPhraseCompletionTest` (8) | 5.5 |
| O-033 | Content-reviewer flag on tutor profiles; admin/reviewer Publish and Unpublish | `tutor_profiles.is_content_reviewer` (phrase migration:61); `User::canReviewContent` `User.php:72-80`; `Filament/Resources/Lessons/RelationManagers/PhrasesRelationManager.php` | admin | Built · **Verified (tests pass)** | `PhraseContentAdminTest` | 6 |
| O-034 | Voice scoring / "Hold to speak" / pronunciation feedback | `M/src/app/(tabs)/speak.tsx` (disabled shell); flag `voice_scoring` (`M/src/lib/features.ts:30`, `B/config/lisan.php:36`) | AM QM | Shell | `speak.tsx:1-10` comment: "disabled shell with no recording behind it" | 5.7, 5.2 |
| O-035 | Speech-to-text, text-to-speech, voice commands, real-time translation | `voice_commands` flag, UI row at `M/src/app/(tabs)/index.tsx:412` (no screen found) | AM QM | Shell (flag only) | `features.ts:40` | 5.7 |
| O-036 | Offline packs | `offline_packs` flag, row with empty `onPress` at `M/src/app/(tabs)/profile.tsx:168` | AM QM | Shell (flag only) | `profile.tsx:168` | 5.7 |

### 2.4 Quran

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-037 | Tanzil importer (`quran:import`): checksum gate, 114 surahs / 6,236 ayat count gate, verbatim store, dry-run, inspect | `B/app/Services/QuranImporter.php`, `QuranXmlParser.php`; `Console/Commands/QuranImport.php`; `config/quran.php` | shared platform only | Built, but the data file is NOT in the repo (`database/data/quran/` holds only README.md), so the tables are empty until the owner adds it · **Verified (tests pass)** | `tests/Feature/QuranImportTest.php` (10); `database/data/quran/README.md` | 5.1, 6 |
| O-038 | Quran text normaliser (diacritic/tatweel/alef variants for matching only) and matcher (`quran:match`, exact + near with diffs) | `Services/QuranTextNormaliser.php`, `QuranMatcher.php`; `Console/Commands/QuranMatch.php` | shared platform only | Built · **Verified (tests pass)** | `tests/Unit/QuranNormaliserTest.php` (4); `QuranImportTest` (`match_finds_diacritic_stripped_text...`) | 5.1, 5.2 |
| O-039 | Quran read-only API: surahs list; ayat range (max 50 per request); source block; no write endpoints; auth required | `api.php:55-56`; `Api/V1/QuranController.php`; `config/quran.php:21` | shared platform only (no client calls it) | Built · **Verified (tests pass)** | `QuranApiAndCreditsTest` (9) | 5.1 |
| O-040 | Credits page with Tanzil credit line, link and file-header notice; footer link | `routes/web.php:107`; `Web/CreditsController.php`; `resources/views/credits.blade.php` | AW QW | Built · **Verified (tests pass)** | `QuranApiAndCreditsTest` (3 credits tests) | 5.1, 6 |
| O-041 | Verse of the day (day-of-year deterministic, verbatim ayah, null if no import; selection marked "NEEDS SCHOLARLY REVIEW") | `Services/VerseOfTheDay.php:19-40`; web `home.blade.php:26-32`, `dashboard.blade.php` | AW QW only (NOT mobile: no mobile reference) | Partial (shows nothing until the data file is imported) | no dedicated test found | 5.1 |
| O-042 | Quran reader (web or mobile), recitation audio, reciters, translations, tafsir, word-by-word, tajweed, hifz, revision | none; mobile flag `quran_reader` unused | none | Not found | no route, view or screen | 5.1 |
| O-043 | Hard-coded Bismillah block with 4 word chips on every Quran-track lesson page | `B/resources/views/learn/lesson.blade.php:25-31` | QW | Seed-demo (sample text typed in a template; should come from imported Tanzil text, and glosses are unreviewed) | file read | 5.1, 6 |
| O-044 | Quranic-Arabic vocabulary courses | DemoSeeder:114-135 region `'quran'` catalogue | QW QM | Seed-demo | 3 courses, 11 modules, 33 lessons of templated text | 5.1 |
| O-045 | Islamic content areas: stories, hadith, seerah, Khulafa, prophets, fiqh, worship, new-Muslim path, comparative religion; source traceability, hadith grading, madhhab | none | none | Not found | no model, seed or field | 5.1 |

### 2.5 AI, experts, social, kids (flags and shells)

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-046 | AI tutor screen (flag `ai_tutor`, off) with "not available yet" state; no AI backend, no AI call anywhere | `M/src/app/ai-tutor.tsx:1-21`; `M/src/components/AiTutorParts.tsx`; server flag `config/lisan.php:37` (not read by any server code) | AM QM | Shell | `ai-tutor.tsx:2-3` | 5.2 |
| O-047 | Expert booking screen (flag `expert_booking`, off): filters UI and empty state, no Book button, no data, no payments | `M/src/app/experts.tsx:1-26`; `M/src/components/ExpertParts.tsx` | AM QM | Shell | `experts.tsx:2-3` | 5.3 |
| O-048 | Kids mode screen (flag `kids_mode`, off): "coming soon" tiles, "Team up" disabled; also gates a `profile.family` row with empty onPress | `M/src/app/kids.tsx:1-24`; `components/KidsParts.tsx`; `(tabs)/profile.tsx:197-202`; `(tabs)/index.tsx:411` | AM QM | Shell | `kids.tsx:2-3` | 8, 5.8 |
| O-049 | Scholar registration / credential verification / approval; expert performance evaluation; human review of AI content | none | none | Not found | no model beyond `tutor_profiles` (headline, bio, specialties, languages, years, is_content_reviewer) | 5.3, 6 |
| O-050 | Friends, challenges, referrals, private groups, teams, competitions, tournaments, prizes | none | none | Not found | none | 5.5 |
| O-051 | Parent accounts, guardian link, consent, parent progress view; schools/institutions/embassy/boards | none (only columns `guardian_name`, `guardian_phone`, `institute_name`, never written by any form or API) | none | Not found | migration `..170000:38-40`; `PROGRESS.md:49-50` | 4, 8, 5.6 |

### 2.6 Gamification and tracking

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-052 | Points (10 per lesson, quiz reward, phrase reward 0), one-time per subject via unique key on `point_events` | `Services/GamificationService.php:27-67`; `config/lisan.php:21-27` | all | Built · **Verified (tests pass)** | `GamificationApiTest` (12), `WebGamificationTest` (9) | 5.5 |
| O-053 | Levels (100 points per level) and progress to next level | `GamificationService.php:131-153` | all | Built · **Verified (tests pass)** | `GamificationApiTest` | 5.5 |
| O-054 | Streak with timezone-aware days; grace days (2 per Mon-Sun week, toggle), `streak_grace_uses` | `GamificationService.php:74-106`; `...add_settings_and_streak_grace.php:17`; `config/lisan.php:26` | all | Built · **Verified (tests pass)** | `StreakGraceAndSettingsTest` (19) | 5.5 |
| O-055 | Weekly streak card (done / grace / today / upcoming; missed shown as upcoming, never red) | `GamificationService.php:162-190`; `B/resources/views/components/dashboard/*`; `M/src/components/GoalStreak.tsx` | all | Built · **Verified (tests pass)** | `DashboardCardsAndPhraseCompletionTest` | 5.5 |
| O-056 | Daily goal (phrases per day 1-20, default 3) | `GamificationService.php:113-120`; migration `add_daily_goal_and_phrase_progress.php` | all | Built · **Verified (tests pass)** | `LearningGoalAndPathTest` | 5.5 |
| O-057 | Quiet mode (no confetti/praise/streak reminders) as a stored setting | `student_profiles.quiet_mode`; `Api/V1/AuthController.php:117-121` | all | Partial (stored; effect only where clients read it) | `StreakGraceAndSettingsTest` | 5.5, 8 |
| O-058 | Leaderboard (all-time or weekly, top 20, "First L." names, opt-out `show_on_leaderboard` default TRUE, children included) | `GamificationService.php:324-357`; `Web/LeaderboardController.php`; `api.php:58`; `M/src/components/RanksView.tsx` | all | Built · **Verified (tests pass)** | `GamificationApiTest`, `WebGamificationTest` | 5.5, 8 |
| O-059 | Badges, achievements, missions, games, storytelling adventures | none | none | Not found | none | 5.5 |
| O-060 | Learner progress summary API (`me/progress`: points, level, streak, week, daily goal) | `api.php:57`; `Api/V1/ProgressController.php` | AM QM | Built · **Verified (tests pass)** | `GamificationApiTest` | 5.6 |
| O-061 | Tutor portal `/teach`: read-only cohort roster with progress, points, last activity and status rule (on track / at risk style bands); names shortened | `routes/web.php:151-152`; `Web/TeachController.php:16-41`; `Services/CohortProgressReport.php:34-70` | tutor (web) | Built · **Verified (tests pass)** | `TeachPortalTest` (6) | 5.6 |
| O-062 | Strengths/weaknesses, learning time, recommendations, exam results, institutional analytics, parent dashboards | none | none | Not found | none | 5.6 |

### 2.7 Live sessions, chat

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-063 | Weekly live sessions generated per cohort (one per week of course length), schedule/start/end/reopen | `B/app/Services/LiveSessionService.php:19-89`; Filament action `Filament/Support/LiveSessionActions.php` | tutor + admin panels; learner AW QW AM QM | Built · **Verified (tests pass)** | `LearningApiTest` (`weekly_sessions_are_generated...`), `TutorPanelTest` (`tutor_can_schedule_start_and_end_a_session`), `AdminPanelTest` (`generate_weekly_sessions_action...`) | 5.3, 5.4 |
| O-064 | Join live session: allowed for admin, the session tutor, or a learner enrolled in the cohort; learners may join from 10 minutes before until scheduled end; returns provider URL (details in section 4) | `routes/web.php:148`; `api.php:62`; `Api/V1/LiveSessionController.php:39-53`; `Web/LearnController.php:145-155`; `Models/LiveSession.php:48-59`; `M/src/hooks/useJoinSession.ts` | all | Built · **Verified (tests pass)** | `LearningApiTest` (`live_session_join_window`) | 5.3, 8 |
| O-065 | Live sessions list for learners; classes tab | `api.php:61`; `M/src/app/(tabs)/live.tsx`; `components/SessionCard.tsx`; web `learn/show.blade.php:92` | all | Built · **Verified (tests pass)** | `LearningApiTest` | 5.4 |
| O-066 | Session recording: tutor/admin paste a `recording_url`; no recording is made by the app | `Filament/Tutor/Resources/LiveSessions/LiveSessionResource.php:104,139-142` | tutor/admin | Partial (manual link) | file read | 5.4, 8 |
| O-067 | Chat: cohort group conversation (created on demand, tutor auto-added) and 1:1 learner-to-cohort-tutor thread; 4,000 char limit; send throttled 60/min; mark read; participants-only access | `Services/ChatService.php:17-85`; `Api/V1/ChatController.php:30-79`; `api.php:65-69`; `routes/web.php:154` (Livewire `ChatRoom`); `M/src/app/chat.tsx`, `conversation/[id].tsx` | all (web learner/tutor, mobile learner) | Built · **Verified (tests pass)** | `LearningApiTest` (`chat_participants_can_message_and_outsiders_cannot`, `learner_can_open_direct_thread_with_tutor`), `TutorPanelTest` (chat tests) | 5.3, 8 |
| O-068 | Real-time chat over Reverb with polling fallback (4 s); broadcast failure is logged and swallowed; default broadcast driver `null` | `Events/MessageSent.php`; `routes/channels.php:5-13`; `M/src/lib/config.ts:22-37`; `B/config/broadcasting.php:18` | all | Partial (optional, off by default) | `ChatService.php:70-75` | 5.3 |
| O-069 | Chat moderation, reporting, blocking, keyword filtering, message deletion, retention | none | none | Not found | only throttle | 8 |
| O-070 | Tutor Filament chat page (list, send, mark read) | `B/app/Filament/Tutor/Pages/Chat.php`; `resources/views/filament/tutor/pages/chat.blade.php` | tutor panel | Built · **Verified (tests pass)** | `TutorPanelTest` (`chat_lists_conversations...`, `chat_ignores_conversations_the_tutor_is_not_part_of`) | 5.3 |

### 2.8 Payments, invoices

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-071 | Order + hosted-checkout flow, gateway abstraction (`sandbox` default, `alinma` adapter; Apple Pay merchant id config) | `Services/Payments/*`; `routes/web.php:137-139`; `api.php:35-39`; `config/lisan.php:57-75` | all | Built (sandbox only; Alinma credentials pending, `docs/README.md:41`) · **Verified (tests pass)** | `PaymentFlowTest` (12) | 5.3, 11 |
| O-072 | Payment webhooks: signature check, idempotent events table, amount-mismatch guard | `routes/web.php:120-122`; `Web/PaymentWebhookController.php`; `PaymentService.php:138,187` | shared | Built · **Verified (tests pass)** | `PaymentFlowTest` (`webhook_with_invalid_signature_is_rejected`, `duplicate_webhooks_are_idempotent`, `amount_mismatch...`) | 6 |
| O-073 | Sandbox hosted-payment page (signed URL) | `routes/web.php:125-126`; `Web/SandboxPaymentController.php` | AW QW AM QM | Built · **Verified (tests pass)** | `PaymentFlowTest` (`web_checkout_end_to_end_with_sandbox_page`) | - |
| O-074 | Mobile return deep link; untrusted redirect rejected | `routes/web.php:132`; `Web/CheckoutController.php` | AM QM | Built · **Verified (tests pass)** | `PaymentFlowTest` (`mobile_return_redirects_to_app_deep_link`, `return_url_rejects_untrusted_app_redirects`) | 6 |
| O-075 | ZATCA phase-1 simplified tax invoice (sequential number, 15% VAT, TLV/Base64 QR) as PDF, web and API; signed link for mobile | `Services/InvoiceService.php:17-92`; `routes/web.php:129,158`; `api.php:72-73` | all | Built · **Verified (tests pass)** | `PaymentFlowTest` | 11 |
| O-076 | Refunds (full/partial) with credit note and enrolment revocation, admin action | `Services/RefundService.php:29-58`; `Filament/Resources/Refunds` | admin | Built · **Verified (tests pass)** | `PaymentFlowTest`, `AdminPanelTest` (3 refund tests) | 11 |
| O-077 | Paid expert sessions, family plans, free tier, subscriptions, scholarships, donations | none | none | Not found | only cohort-course orders exist | 11 |

### 2.9 Admin and tutor panels (Filament)

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-078 | Admin panel `/admin`: resources Tracks, Courses (+modules), Lessons (+phrases), Quizzes, Dialects, Cohorts, LiveSessions, Enrollments, Orders, Payments, PaymentWebhookEvents, Refunds, Invoices, Users | `B/app/Providers/Filament/AdminPanelProvider.php:17-25`; `B/app/Filament/Resources/*` | admin | Built · **Verified (tests pass)** | `AdminPanelTest` (11), `LearningEngineAdminTest` (3) | 6, 5.4 |
| O-079 | Admin dashboard widgets: stats, revenue chart, latest orders | `Filament/Widgets/*` | admin | Built · **Verified (tests pass)** | `AdminPanelTest` | 5.6 |
| O-080 | Tutor panel `/tutor`: own cohorts and sessions only (`TutorScope`), stats and upcoming-sessions widgets, chat | `Providers/Filament/TutorPanelProvider.php:42-50`; `Filament/Tutor/*` | tutor | Built · **Verified (tests pass)** | `TutorPanelTest` (9) | 5.3 |
| O-081 | Admin and tutor panels render in Arabic RTL with their own `app/Filament/lang/ar.json` | `Filament/lang/ar.json`; `AdminPanelTest` (`admin_pages_render_in_arabic_rtl`) | admin tutor | Built · **Verified (tests pass)** | as stated | 5.7 |
| O-082 | Content approval workflow with scholar sign-off, versioning, audit trail, report-incorrect-content, withdrawal | none (only the phrase publish gate, O-029) | none | Not found | none | 6 |

### 2.10 Accessibility, i18n, UI, dev tooling

| ID | Feature | Where implemented | Surfaces | Status | Evidence | Req |
|---|---|---|---|---|---|---|
| O-083 | UI languages: en + ar with full RTL on web (`lisan.locales`, `rtl_locales`) and mobile (`LOCALES` registry; Urdu registered and disabled) | `B/config/lisan.php:16-19`; `B/lang/ar.json` (about 360 string lines); `M/src/i18n/ar.ts` (487 lines) vs `en.ts` (484); `M/src/i18n/locales.ts:26-31` | all | Built (2 languages) · **Verified (tests pass)** | `PortalPagesTest`, `AdminPanelTest` | 5.7 |
| O-084 | Accessibility affordances: about 169 `accessibilityLabel`/`accessibilityRole` props in mobile `src`; about 83 `aria-` attributes in web views; 44 px touch targets used in markup; `prefers-reduced-transparency`/forced-colors fallback in CSS (`app.css:416`); no skip-link found; no reduced-motion handling found in `mobile/src`; contrast / focus-order audit is open in `docs/design-v2/PROGRESS.md:53-54` | many | all | Partial | grep counts (this review) | 5.7, 5.8 |
| O-085 | Design system v2/v4: tokens, 61-icon set, UI kit pages (`/dev/ui-kit` local only; mobile `ui-kit.tsx`, `dev-previews.tsx`) | `B/resources/css/app.css`; `B/resources/views/components/ui`; `M/src/theme/tokens.ts`; `M/src/ui` | all | Built · **Verified (tests pass)** | `UiKitPageTest` (3) | 5.8 |
| O-086 | Emerald Home: mobile Home with emerald curved header, quick-link strip, 8-tile service grid, continue card, streak/goal cards; web landing with lattice panel | `M/src/app/(tabs)/index.tsx:100-125,262-300`; `B/resources/views/home.blade.php` | all | Built (no test, code read) · **Code only (not run)** | files named | 5.8 |
| O-087 | Home-screen tile grid on mobile (Lessons, Quran, Phrases, Speaking, Classes, Tutor chat, Ranks, More) | `M/src/app/(tabs)/index.tsx:111-120` | AM QM | Built · **Code only (not run)** | file read | 5.8 |
| O-088 | Dark mode (web toggle + system; mobile System/Light/Dark setting) | see section 5 | all | Built (to be removed; decision: light only) · **Code only (not run)** | section 5 | 5.8 |
| O-089 | Server-driven feature flags per user/tenant | none: mobile flags are build-time `EXPO_PUBLIC_FEATURE_*`; server flags in `config/lisan.php:35-40` are read by no controller or view | none | Not found | `features.ts:5-8` ("NOT built") | 6 |
| O-090 | Public company/seller identity on invoices: default VAT number `300000000000003` and CR `1010000000` are placeholders | `B/config/lisan.php:49-55` | all | Seed-demo (placeholder values) | file | 11 |

### 2.11 Feature flags and what each gates

| Flag | Default | Where | Gates |
|---|---|---|---|
| `LISAN_FEATURE_VOICE_SCORING`, `_AI_TUTOR`, `_EXPERT_BOOKING`, `_KIDS_MODE` (backend) | false | `B/config/lisan.php:35-40` | nothing today (grep finds no consumer) |
| `EXPO_PUBLIC_FEATURE_VOICE_SCORING` | off | `M/src/lib/features.ts:30` | "Hold to speak" shell on Speak tab |
| `..._AI_TUTOR` | off | `:31` | `/ai-tutor` route and a Home row (`index.tsx:184`) |
| `..._EXPERT_BOOKING` | off | `:32` | `/experts` route and a Home row |
| `..._KIDS_MODE` | off | `:33` | `/kids` route, Home row (`index.tsx:411`), Me "Family" row (`profile.tsx:197-202`) |
| `..._QURAN_READER` | off | `:34` | declared, consumed nowhere |
| `..._DAILY_GOAL`, `_QUIET_MODE_SETTINGS`, `_GRACE_DAYS`, `_TEACHER_PREFERENCE` | ON | `:35-38` | goal card, quiet-mode setting, grace-days UI, teacher-gender preference row |
| `..._OFFLINE_PACKS` | off | `:39` | empty "Offline packs" row in Me (`profile.tsx:168`) |
| `..._VOICE_COMMANDS` | off | `:40` | row on Home (`index.tsx:412`) |
| `LISAN_SEQUENTIAL_UNLOCK` | true | `config/lisan.php:31` | read-side locking in the learning path |
| `PAYMENT_GATEWAY` | sandbox | `config/lisan.php:59` | sandbox vs Alinma |
| `LIVE_PROVIDER` / `JITSI_DOMAIN` | jitsi / `meet.jit.si` | `config/lisan.php:77-80` | live-session room provisioning |
| `EXPO_PUBLIC_REALTIME_ENABLED` + `..._REVERB_KEY` | off | `M/src/lib/config.ts:22-29` | mobile websocket chat |
| `APP_VARIANT` | unset | `M/app.config.js:4` | single-track build |

### 2.12 Tests present (read, not run): 176 test methods in 20 files

`tests/Feature`: `DashboardCardsAndPhraseCompletionTest` (8, dashboard cards, phrase completion), `GamificationApiTest` (12, points/quiz/leaderboard/progress API), `LearningApiTest` (9, register, catalogue, enrolment, live-join window, weekly sessions, chat, direct thread), `LearningGoalAndPathTest` (11, goal and path), `LessonPhrasePracticeTest` (5), `PanelAccessTest` (13, role/panel isolation), `PaymentFlowTest` (12, checkout, webhooks, refunds, deep links), `PhraseContentTest` (15, phrase review gate and API), `PortalPagesTest` (4, public/learner pages, web registration), `QuranApiAndCreditsTest` (9), `QuranImportTest` (10), `StreakGraceAndSettingsTest` (19), `TeachPortalTest` (6), `UiKitPageTest` (3), `WebGamificationTest` (9); `tests/Feature/Filament`: `AdminPanelTest` (11), `LearningEngineAdminTest` (3), `PhraseContentAdminTest` (4), `TutorPanelTest` (9); `tests/Unit/QuranNormaliserTest` (4). No mobile test files were found (no `*.test.*` under `M/src`). No test asserts anything about Jitsi room security, child accounts, DOB, or the Bismillah block.

---

## 3. Content reality

| Item | Real / demo | Count and notes (source) |
|---|---|---|
| Tracks | demo | 2 (`professionals`, `quran`) `DemoSeeder.php:84-100` |
| Courses | demo | 6: 3 pro (Business Arabic Foundations 8w SAR 1,200; Arabic for Meetings & Presentations 10w 1,650; Gulf Workplace Communication 6w 1,450), 3 quran (Quranic Vocabulary 80% Words 8w 750; Nahw & Sarf Fundamentals 12w 1,100; Quranic Arabic for Kids 8-12 10w 600) `DemoSeeder.php:160-190` |
| Modules | demo | 22 (11 pro, 11 quran) counted from seeder arrays |
| Lessons | placeholder text | 66 (3 per module, all auto-generated: "Lesson n of ..., Watch the short video, review the vocabulary list..." `DemoSeeder.php:204-216`); no `video_url`, no audio |
| Course materials | placeholder | 12 rows, all `https://example.com/workbook.pdf` and `https://example.com/flashcards` `DemoSeeder.php:222-223` |
| Quizzes | demo | 2 (one per track, on the first lesson only), 3 questions each = 6 questions `DemoSeeder.php:56-76` |
| Phrases | demo draft | 1 phrase ("How much is this?") with 3 dialect variants (gulf, egyptian, levantine), 2 word glosses; saved as DRAFT with no reviewer so invisible to learners until published; PhraseDemoSeeder is NOT called by DatabaseSeeder (run manually) `PhraseDemoSeeder.php` |
| Dialects | real list, not scholar reviewed | 9 (msa, saudi-najdi, saudi-hijazi, gulf, egyptian, levantine, iraqi, maghrebi, sudanese) `DialectSeeder.php` |
| Cohorts / live sessions | demo | 12 cohorts (a running "Nov 2026 Evening" and an upcoming "Jan 2027 Weekend" per course); one session per course week per cohort = 108 sessions, rooms provisioned on the public Jitsi domain |
| Users | demo | 1 admin, 3 tutors (omar, aisha, yusuf), 5 students (incl. one Child with guardian_name and institute_name), all `@lisan.test`, ALL passwords `password` `DemoSeeder.php:23-25,105-150` |
| Orders / payments / invoices | demo | 8 sandbox orders through the real pipeline `DemoSeeder.php:286-312` |
| Chat | demo | 6 cohort conversations + 5 seeded cohort messages + 1 direct thread (2 messages) |
| Quran text | NOT present | `database/data/quran/` contains only README.md; `quran_ayat` / `quran_surahs` are empty until the owner adds Tanzil files and runs the importer; verse of the day shows nothing until then |
| Quran text typed in templates | placeholder | Bismillah + 4 glosses hard-coded in `learn/lesson.blade.php:27-30` |
| Tutor bios | demo | generated sentence "has taught Arabic ... for N years" `DemoSeeder.php:125` |
| Translations | partial | Arabic course titles real-looking; `summary_ar` is set to the Arabic TITLE (not a summary) `DemoSeeder.php:200`; `description_ar` and `outcomes_ar` not seeded |
| Seller details | placeholder | VAT `300000000000003`, CR `1010000000` `config/lisan.php:52-53` |

Conclusion: there is no real curriculum content. The Quran "app" has no Quran text loaded in the repo and no reader.

---

## 4. Data and safety facts relevant to children (facts only)

**Users table** (`B/database/migrations/0001_01_01_000000_create_users_table.php:14-30`): id, name, email (unique), email_verified_at, password, role, phone, locale, country (ISO-2), timezone, avatar_path, is_active, last_login_at, remember_token, timestamps. `sessions` table stores `ip_address` and `user_agent` (`:38-45`; session driver default `database`, `config/session.php:21`).

**student_profiles** (`...create_catalog_tables.php:31-45` plus later migrations): learner_type (professional|child|general, default general), preferred_track_id, arabic_level, `date_of_birth` (nullable full DATE), `guardian_name`, `guardian_phone`, `institute_name`, company_name, job_title, vat_number, dialect_id, total_points, current_streak, longest_streak, last_activity_on, `show_on_leaderboard` (default TRUE; comment: "children can be hidden by a guardian"), daily_goal, quiet_mode, grace_days_enabled, teacher_gender_preference. `date_of_birth` is cast `date` (`Models/StudentProfile.php:18`) but NO form, controller, API endpoint, resource or seeder writes it, and `guardian_name`/`guardian_phone`/`institute_name` are written only by the seeder (`DemoSeeder.php:148-149`) and `institute_name` by the API profile update (`Api/V1/AuthController.php:100,103`). `UserResource` (`Http/Resources/UserResource.php:14-38`) returns email, phone, country, timezone, learner_type, teacher_gender_preference to the owner; it does not return DOB or guardian fields.

**Roles**: student, tutor, admin (`Enums/UserRole.php`). No parent role. Tutor-profile extra: `is_content_reviewer`.

**What a "child" learner type does in code**: it is stored and echoed (`LearnerType::Child`, `AuthController` web `:61,76`, API `:27,42,94`, account page `account/show.blade.php:24-27`, mobile `welcome.tsx:129`, `profile.tsx:25`). No code branches on `LearnerType::Child` (grep of `app`, `resources`, `config`, `M/src` finds only validation, storage and display). A child can register himself, with no age gate, no consent, no guardian link and no DOB; any user can later switch their own learner type in Account. A course `audience = kids` exists as a catalogue tag only and is not tied to learner type. Child accounts appear on the public-to-enrolled leaderboard as "First L." by default (`GamificationService.php:324-357`).

**Chat controls**: participants-only authorisation (`ChatController.php:77-79`, `channels.php:10-12`); learner may open a direct thread only if enrolled in a cohort that has a tutor (`ChatController.php:35`); 4,000-char limit; throttle 60/min; admin can listen to any conversation channel (`channels.php:11`). No profanity/keyword filter, no report, block, mute, delete, no read-only-for-minors, no guardian visibility, no retention rule. Messages are stored in plain text in `messages`. A tutor can message any learner of own cohort; direct 1:1 learner-tutor threads are private to the two participants and admins can read them via the admin channel rule.

**Live sessions (HIGH issue, as flagged by the owner)** - precise facts:

1. Provider default is the PUBLIC Jitsi instance: `LIVE_PROVIDER` defaults `jitsi`, `JITSI_DOMAIN` defaults `meet.jit.si` (`B/config/lisan.php:77-80`). `LiveSessionService` comment: "MVP uses Jitsi Meet rooms, which need no API keys" (`:13-15`).
2. Room name construction (`LiveSessionService.php:115-124`, `provisionRoom`): `'Lisan-' . Str::studly(Str::slug(course slug)) . '-' . {live_session id} . '-' . Str::lower(Str::random(6))`, e.g. `Lisan-QuranArabicForKids-47-k3x9ab`. URL is `https://meet.jit.si/{room}`.
3. Guessability: the prefix is constant and the course slug is public (catalogue and URLs), the session id is a small sequential integer, and only the last 6 characters are random (lower-case alphanumeric, about 36^6 = 2.2 billion possibilities, generated by Laravel's `Str::random`, a CSPRNG). Brute-force guessing is therefore not trivial but the room name is a short, non-secret capability: it is the ONLY protection.
4. Access control on the Jitsi side: none configured by the app. `join_url` and `host_url` are set to the SAME URL (`:120`); there is no JWT, no room password, no lobby/knock setting, no moderator token, no `config.` or `interfaceConfig` restriction, no e2ee, no `requireDisplayName`; on the public instance the first person to enter becomes moderator, and anyone who obtains the URL can enter and be seen/heard by the class. The app also adds `config.prejoinPageEnabled=false` to the URL fragment (`:106-110`), which skips the pre-join screen where a user would check camera, name, and consent, and passes the learner's real full name as `userInfo.displayName` in the URL fragment (`:107`).
5. Authorisation before the URL is returned (this is the only app-side control): `LiveSessionController::join` (`Api/V1/LiveSessionController.php:39-53`) and `LearnController::join` (`Web/LearnController.php:145-155`) allow admin, the session's tutor, or a learner enrolled in the cohort (`isEnrolledIn`), and enforce the join window (10 minutes before start until scheduled end, or while status is live). After that, the URL is a bearer link: it can be copied, forwarded or reused after the session ends (nothing rotates or revokes it; session status `ended` only blocks the app endpoint).
6. No guardian link: no code sends or shows a join link to a parent or guardian, there is no guardian account, and no parent-observer mode. No attendance of a second adult, no "two adults present" rule, no recording consent, no co-teacher/moderator concept, no kick/mute control in the app.
7. Recording: the app does not record; tutors/admins can paste a `recording_url` that is then shown to learners (`LiveSessionResource.php:104,139-142`); nothing restricts which host that link points to.
8. Where the URL is visible: returned in JSON to the app and via redirect on web; admin/tutor can read and edit `join_url`/`host_url` in Filament forms (`Resources/LiveSessions/LiveSessionResource.php:109-114`). Not exposed in `LiveSessionResource` (API) listing. `meet.jit.si` is a third-party public service with its own terms and no control of its logs by us.
9. Other providers: `provider` column supports `zoom|agora|external` (`...170100:62`), but only `jitsi` is auto-provisioned; for any other provider the stored URL is returned as is.

**Logging of personal data**: `Log::warning` in `ChatService.php:74` logs message id and exception text; `PaymentService.php:138,187,209` logs payment/event ids and gateway; no log call writes names, emails, DOB or message bodies. Laravel's default stack logger, `last_login_at`, session IP/user-agent in the database. `Models/PaymentWebhookEvent` stores raw gateway payloads (table `payment_webhook_events`). No analytics or crash SDK was checked in `package.json` for mobile (not reviewed).

**API auth and rate limits**: Sanctum bearer tokens, no expiry (`config/sanctum.php:53`). Throttles: register 10/min, login 10/min (`api.php:19-20`; web `routes/web.php:113,115`), quiz attempt 30/min, chat send 60/min, web phrase completion 120/min. No other endpoint (catalogue, quran, leaderboard, join) has an explicit throttle beyond Laravel's global API default (not verified). Public unauthenticated endpoints: tracks, courses, dialects. Quran endpoints require auth (`QuranApiAndCreditsTest` `api_requires_authentication`). Dev routes (`/dev/*`) only when `APP_ENV=local` (`routes/web.php:97-101`).

**Other facts**: `learn/lesson.blade.php:14` renders `video_url` as an iframe from any URL entered by staff; leaderboard default-on for all learners including children; teacher-gender preference is stored privately per learner but nothing in code filters tutors by it (grep).

---

## 5. Dark mode footprint (for removal; light only is the decision)

Web:
- `B/resources/css/app.css`: 17 lines mention `dark`; the `[data-theme='dark']` token block (about lines 104-130, "NOT IN DESIGN... derived") and `[data-theme='dark'] .raise-tile` / `.raise-round` overrides (`:544,558`); header comment `:19`.
- `B/resources/views/components/layouts/app.blade.php`: `<meta name="color-scheme" content="light dark">` (`:12`), the pre-paint script reading `localStorage('lisan-theme')` and `prefers-color-scheme` (`:13-22`), and the header toggle button (`:74-76`) with two translated aria labels ("Switch to dark mode" / "Switch to light mode", present in `B/lang/ar.json`).
- `B/resources/views/dev/ui-kit.blade.php`: 4 mentions (local-only showcase of both themes).
- `B/resources/views/welcome.blade.php`: 28 `dark:` classes (stock Laravel welcome page, not routed from `routes/web.php`; deletable).
- `B/resources/views/filament/tutor/pages/chat.blade.php`: `.dark` selectors (about 8 rules, `:13-37`) for the Filament panel's built-in dark mode (Filament panels have dark mode on by default; no `->darkMode(false)` in either panel provider, so removal also needs `->darkMode(false)`).
- No `dark:` Tailwind utilities are used anywhere else in `resources/views` (count 1 in `layouts/app`, which is the toggle's aria string, and 28 in welcome).

Mobile:
- `M/src/theme/tokens.ts`: `darkTokens` (7 `dark` mentions) and `onFill`/`onDark` helpers.
- `M/src/theme/palette.ts`: `darkColors` (`:90-91`), `makeShadow(isDark)` (`:117-123`), `trackPalette(c)` receives either set.
- `M/src/theme/ThemeProvider.tsx`: `ThemeMode 'system'|'light'|'dark'`, `useColorScheme()`, `isDark`, `ThemeScope`, `useShadow` (`:8-77`); persisted theme preference in prefs storage.
- `M/src/app/_layout.tsx:84-92`: `DarkTheme`/`DefaultTheme` selection and `StatusBar` style by `isDark`.
- `M/src/app/(tabs)/profile.tsx:50,246-256`: the System/Light/Dark segmented control and i18n keys `profile.themeSystem|themeLight|themeDark` (en.ts, ar.ts).
- `M/src/app/dev-previews.tsx:210-212,374-378` and `ui-kit.tsx`: light-and-dark side-by-side previews (dev only).
- `M/src/ui/Chip.tsx:3,48`: `onDark` is NOT dark mode (it is "text on a dark panel"; keep).
- `docs/design-v2/PROGRESS.md:21-22`: UI-kit pages documented as "light and dark side by side".
Caution when removing: `onDark`, `.hero` dark panels, `--ink-surface` and `--color-brand-900` are dark SURFACES inside light mode and must stay.

---

## 6. Gaps versus the owner's requirements (no code at all)

- 5.1: Quran reader (web and mobile), recitation audio, reciters, translations, tafsir, word-by-word, tajweed, hifz and revision, hadith, seerah, Khulafa, prophets, fiqh, worship rulings, new-Muslim path, comparative religion, social responsibility; source/grade/madhhab fields. The Quran text itself is not loaded (data file absent).
- 5.2: any AI (LLM calls, RAG, grounding, citation check against the verbatim table, escalation to a scholar, fatwa gate, AI-generated courses/quizzes, real-time translation). Only an inert shell with no backend.
- 5.3: scholar/expert registration, credential verification, approval, subject/fiqh specialisation, on-demand expert booking, paid consultations, expert evaluation (only a tutor profile and a reviewer flag exist).
- 5.4: assignments, homework, manual grading, exams, transcripts, promotion, academic year, classrooms, prerequisites, certificates (stub table only), country/school curriculum configuration, LTI/OneRoster/QTI/xAPI/SCORM, institutional management.
- 5.5: badges, missions, games, storytelling, friend challenges, invites, referrals, groups, teams, school-vs-school, tournaments, seasonal challenges, prizes.
- 5.6: parent, school, board, embassy dashboards; strengths/weaknesses, time-on-task, recommendations, exam analytics, exports, institutional analytics.
- 5.7: languages beyond en/ar; speech-to-text, text-to-speech, pronunciation scoring, audio playback of phrases, voice navigation, offline packs, real-time translation.
- 5.8: kids/teens/adults differentiated experiences (shell only), men/women group spaces, light-only enforcement.
- 6: scholarly board, review workflow with versioning and audit trail, report-incorrect-content, withdrawal, accreditation records, server-driven flags.
- 8: parental consent, age assurance, guardian link/parent accounts, child-safe live rooms, chat moderation/reporting/blocking, minimum-data DOB handling (year only), retention and deletion tools, data export, privacy notice and consent screens in the apps.
- 10/11: tenant/organisation model, free tier, family plan, school licensing, scholarships, donations, sponsorship.
- Platform: password reset, email verification, token expiry/rotation, push notifications, analytics, crash reporting (not found in this review), mobile unit/e2e tests, EAS/store build config and per-variant icons.

---

## 7. Corrections and additions to file 19

1. **Verse of the day on mobile**: file 19 section 3 says "mobile Home design replaces hardcoded verses". The mobile app has no verse-of-the-day and calls no Quran endpoint (`M/src/api/endpoints.ts` has none; only `conversation/[id].tsx` and `enrollment/[id]/index.tsx` match "verse/ayah" words). Verse of the day is web-only (`CatalogController.php:15-23`, `DashboardController.php:56`) and shows nothing until the Tanzil file is imported (file absent).
2. **Hard-coded Quran text** is missing from file 19: `learn/lesson.blade.php:25-31` prints a typed Bismillah and word glosses on every Quran lesson, contrary to the "Quran text only from the database" rule in `database/data/quran/README.md`.
3. **Quran data not in repo**: file 19 says Quran text is "imported"; the importer exists but `database/data/quran/` has only a README. API/VOTD return empty until the owner supplies the files.
4. **Child safety detail**: `date_of_birth` is never collected or written (file 19 implies it is a live field to fix; it is an unused column), and `show_on_leaderboard` defaults TRUE for children. `guardian_*` columns are written only by the seeder.
5. **Live-session security**: file 19 says "Jitsi ... not acceptable"; the precise facts (host_url equals join_url, prejoin disabled, name in URL fragment, 6 random characters, no lobby/password/JWT, bearer link survives the session) are in section 4 here. File 19 calls it "Built"; it should read "Built, high-risk default".
6. **Roles**: file 19 says "No scholar or reviewer role". There IS a `tutor_profiles.is_content_reviewer` flag with a DB-level publish rule for phrases (`User.php:72-80`, phrase migration CHECK). It is not a scholar workflow but it is a reviewer gate.
7. **Mobile variants**: file 19 says variants are "not yet differentiated beyond name, id and accent colour". Confirmed, plus: the only runtime effects are the five `LOCKED_TRACK` uses in section 1.2; no EAS config or per-variant assets exist; the QM build has no Quran-specific screen at all.
8. **Web is not two apps**: confirmed; additionally Pro track slug is `professionals` while code is `pro` (URL `tracks/professionals`), and `logo-mark`/`tracks.color` use indigo `#3346A8` for Pro while the UI chips use teal (inconsistent brand colour for the Arabic app; Pro is teal in `M/src/theme/palette.ts:80`).
9. **Test counts**: file 19 says tests were not checked; there are 176 test methods in 20 files (section 2.12), none for mobile and none on child/live-room security.
10. **Sanctum tokens never expire** and password reset / email verification do not exist; neither is in file 19.
11. **Leaderboard**: file 19 says "public to enrolled users (no age-banding found)"; accurate and extended: opt-out is default-on for everyone and shows "First L." plus level.
12. **`recording_url`** is a manually pasted link, not an app recording; file 19 does not mention it.
13. Statement "Certificates table and model exist" is correct, but there is no issuing code at all, not only no PDF.
14. File 19 section 8 "Light mode only: Not met" is correct; counts in section 5 here are the verified footprint.

## 8. Changes since this inventory (Phase 1 slice and design v5, checked at commit 5d3a22e, 2026-12-09)

Sections 1 to 7 describe the code before Phase 1. The rows below supersede them where they differ. Checked by reading the code and running the suite at 5d3a22e: 262 tests, 261 passed, 1 skipped, 0 failed; mobile type check passed; both mobile apps export for Android and web. No end-to-end tests exist for web or mobile.

| Row | Was | Now | Evidence |
|---|---|---|---|
| O-004 | Tokens never expire | Tokens expire after 30 days (`SANCTUM_EXPIRATION`) | `config/sanctum.php:53`; `DayOneSafetyTest::test_login_tokens_expire` · **Verified (tests pass)** |
| O-005 | 3 roles | 4 roles: student, parent, tutor, admin; child profiles are student accounts with an age band, owned by a parent | `app/Enums/UserRole.php`; `GuardianChildApiTest`, `RolesAndPermissionsTest` · **Verified (tests pass)** |
| O-007 | Learner type label only | Age band on child profiles (3-5 to 16-17) drives leaderboard exclusion and consent; `lisan:check-age-bands` command | `AgeBandTest`, `CheckAgeBandsCommandTest` · **Verified (tests pass)** |
| O-008 | No reset, no verification | Email verification built (signed link, 60 minutes, branded per site, in the user's language; consent refused until verified). **Password reset still Not found** | `VerificationEmailTest`, `ParentConsentTest` · **Verified (tests pass)** |
| O-012, s1.1 | One web site with two track pages | Two web sites chosen by host name (`LISAN_PRO_HOSTS`, `LISAN_QURAN_HOSTS`), each with its own home; other-app pages redirect to the sister site or 404; unknown host shows a chooser | `config/lisan.php:41-44`; `TwoSitesTest` · **Verified (tests pass)** |
| s1.2 | Mobile variants differ by name, id and one tile | Design v5 "Riwaq" gives Lisan Pro and Lisan Quran distinct designs (commit 55cca24); app profile per app (`LISAN_APP`) | `AppProfileTest` · **Verified (tests pass)** for the profile; screens Code only |
| O-037 | Tanzil data file absent | `database/data/quran/quran-uthmani.xml` and `.sha256` present; import checks the checksum | `QuranImportTest` · **Verified (tests pass)** |
| O-039, O-042 | No reader | Reader API (surahs, ayat, last-read) behind `feature:quran_reader` middleware, 404 when off, off in every release; reading needs active consent; last-read records a progress event. Mobile screen `parent/reader/[id].tsx` exists but does **not** check the flag (plan 20 G-3) | `routes/api.php:69`; `QuranReaderTest` · **Verified (tests pass)** for the API |
| O-041 | Verse of the day unflagged | Behind its own flag, off by default | `VerseOfTheDayFlagTest` · **Verified (tests pass)** |
| O-043 | Typed Bismillah on Quran lessons | Removed; a test fails if typed religious text returns to the views | `NoTypedReligiousTextTest` · **Verified (tests pass)** |
| O-051 | No parent accounts or consent | Parent sign-up (web and API), child profiles, versioned consent with withdrawal, parent portal with per-child progress | `ParentPortalTest`, `ParentConsentTest`, `GuardianChildApiTest` · **Verified (tests pass)** |
| O-058 | Children listed by default | Child age bands never listed; adults still opt-out (listed by default) | `GamificationService.php:336-340`; `DayOneSafetyTest` · **Verified (tests pass)** |
| O-088, s5 | Dark mode on web, mobile and panels | Light mode only: no dark palette, no theme switch, panels `darkMode(false)` | `LightModeOnlyTest` · **Verified (tests pass)** |
| new | none | Admin and tutor panel sessions: 30 minutes idle, 8 hours absolute, "remember me" ignored | `StaffSessionLimitsTest` · **Verified (tests pass)** |
| O-063 to O-065 | Live sessions on public Jitsi | **Unchanged**: still on by default with `meet.jit.si` and no child check (plan 20 G-1) | `config/lisan.php` |
| O-067 to O-069 | Chat without moderation | **Unchanged** (Wave 1 item F-101) | none |
| O-089 | No server flags | **Unchanged**: `feature:` middleware reads config values only, not per environment, brand or user, no audit log (Wave 1 item F-103) | `EnsureFeatureEnabled` |

## 9. Wave 1 changes (safety and security, commits dd39222 to 522c240, 2026-12-10)

Suite at 522c240: 350 tests, 349 passed, 1 skipped (PostgreSQL-only CHECK), 0 failed. Both mobile apps type-check and export for Android and web. No end-to-end tests exist yet.

| Row | Now | Evidence |
|---|---|---|
| O-089 (server flags) | Built: `feature_flags` and append-only `feature_flag_audits`; `App\Services\Features` (all-apps value AND per-app value; per-app can only switch off); `lisan:flag`; Admin > Safety > Feature flags; `GET /api/v1/features`; mobile `useFeature` / `FeatureGate` | `FeatureFlagsTest` (11) |
| O-063 to O-065 (live) | Gated: off unless `live_sessions` is on; child accounts never get a link (controllers and service) | `SafetyGatesTest` |
| O-051 (parent sign-up) | Gated: parent sign-up and child creation off unless `parent_registration` is on | `SafetyGatesTest` |
| O-042 (mobile reader) | `parent/reader/[id].tsx` and its button follow the `quran_reader` server flag | code; mobile type check |
| O-008 (reset) | Built: password reset web, API, both mobile apps; devices list and sign out everywhere | `PasswordResetTest` (7), `DeviceSignOutTest` (4) |
| new (staff MFA) | Built: authenticator app with recovery codes or email codes on both panels; optional (`LISAN_STAFF_MFA_REQUIRED`) | `StaffMultiFactorTest` (5) |
| O-069 (chat moderation) | Built: report, block, admin moderation queue; chat closed to child accounts (`chat_for_minors`, off) | `ChatModerationTest` (8) |
| O-058 (leaderboard) | Opt-in (existing profiles reset to unlisted); no child listed or shown a leaderboard; one board per app | `LeaderboardSafetyTest` (5) |
| s4 logging and third parties | No tracking SDK; Google Fonts removed (self-hosted); list published at `/third-parties` | `ThirdPartyInventoryTest` (4); file 42 |
| O-046 (AI) | `adult` middleware refuses child accounts on every AI route; `is_minor` in `/me` | `AiChildSafetyTest` (4); file 43 |
| DOB column | Drop still not run; `lisan:verify-dob-removal` and a full runbook added | `VerifyDobRemovalTest` (2) |

## 10. Test baseline (2026-12-10, f151925)

End-to-end suites now exist: `e2e/` (Playwright: Lisan Pro and Lisan Quran websites, both apps' web builds; accessibility and Arabic checks) and `e2e-native/` (Maestro flows for both native Android apps). Every Wave 1 row in section 9 has flows on the websites and app web builds, all passing; the native Android run is pending (disk space). Backend: SQLite 374/373 passed, 1 skipped; PostgreSQL 374/374 passed. Owner decisions D-2, D-3, D-5 to D-9 are in the code (plan 20 s15).

## 11. Wave 2 changes: board tooling and lesson player (branch wave2/board-and-lessons, 7db9193)

| Area | What exists now | Tests |
|---|---|---|
| Scholar role and portal (F-094, F-109) | Scholar accounts registered and verified by an admin (evidence location kept), suspend and reject; `/scholar` panel for verified scholars with MFA: review queue, questions, content reports | BoardWorkflowTest, BoardScreensTest; Playwright board flows on both sites and both app builds |
| Content review (F-063, F-039, F-058A, F-099) | Content items for every area with versions, per-version approvals by scholars, two approvals by default, per-school approval for fiqh and worship, depiction block, hadith reference and grade, source-only areas tied to an approved licensed source; admin publishes; learners see who reviewed and when | Same |
| Reports and questions (F-066, F-061) | Error reports on published content (accept withdraws the item); questions to a scholar for adults only; both behind flags that are off | Same; native flows f061, f066 written |
| Audit log | Append-only log of board actions | BoardWorkflowTest |
| Lesson player (F-105) | Chapters, English and Arabic caption tracks (DRAFT until checked), transcript, vocabulary, lesson materials, exercises, reviewer and date, resume; DEMO lessons labelled and refused in production; admin editors; demo data for Lisan Pro from the narrated demo videos | LessonPlayerTest (12); Playwright player flows on both sites and both app builds; native flow f105 written |
| Expert registry (F-062) | Teacher credentials checked by an admin (document location only), expiry and daily lapse job, verification gate on groups and content review, school as specialisation, adult star ratings, 'Verified teacher' on both websites and both apps | TeacherRegistryTest (10); Playwright teacher flows on both sites and both app builds; native flow f062 written |
| Accessibility (F-095) | Automated WCAG 2.2 A/AA audit with no serious or critical finding on both websites and both app web builds, English and Arabic; skip link, focusable main region and reduced motion on the websites; app course cards, module sections and the lesson transcript button announce their visible text; public statement at `/accessibility` with known gaps (people testing with TalkBack and VoiceOver, iPhone, app text capped at 110%) | AccessibilityStatementTest (3); Playwright a11y audits on both sites (6) and both app builds (4) |
| Urdu (F-043) | Urdu on both websites and both apps behind the `urdu` flag (off by default; refused by the server while off); right to left; 188 machine-drafted core strings marked DRAFT (review list in docs/i18n/urdu-review.csv), English for the rest; DRAFT notice on the websites, DRAFT label in the app pickers | UrduLocaleTest (7); Playwright Urdu flows on both sites and both app builds; native flow f043 written |
| Pricing structure and scholarships (F-098) | Nothing to pay enrols without the gateway; scholarships behind the `scholarships` flag on both websites and both apps (adults apply, an admin awards or declines, the discount comes off before VAT and shows at checkout); plan tiers individual, family, school with no price and off; no prices set | ScholarshipTest (9); Playwright scholarship flows on both sites and both app builds; native flow f098 written |

Religious content: none written or imported. Tests use TEST text only.

## Change log
- 2026-12-09: verification run added; every Built row labelled Verified (tests pass) or Code only (not run). Count of 176 test methods is confirmed; the runner reports 192 tests because of a data provider.
- 2026-12-09 (Wave 0): section 8 added: what the Phase 1 slice and design v5 changed, checked at 5d3a22e.
- 2026-12-10: section 10, test baseline.
- 2026-12-10 (Wave 2): section 11, board tooling and lesson player.
