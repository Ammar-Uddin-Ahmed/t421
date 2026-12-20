# 19 - Current build versus the requirements brief (gap analysis, 2026-12-09)

**Surface structure the brief expects:** 2 mobile apps and 2 web apps (Quran and Islamic learning; Arabic learning).
**Surface structure actually in the repo:** see section 1. This is the first thing to correct in any status statement to your manager.

**Superseded in detail by [33-our-apps-feature-inventory.md](33-our-apps-feature-inventory.md) (2026-12-09).** File 33 is the row-by-row inventory with file and line evidence (O-001 to O-090). Where this file and file 33 differ, file 33 wins. The corrections from file 33 s7 are applied below and listed in the change log.

**Method and limits.** I read routes, models, migrations, config, feature flags, services and screen files in `backend/` (Laravel + Filament) and `mobile/` (Expo), plus `docs/design-v2/PROGRESS.md`. I did **not** run either app, did not run tests, and did not open every screen. "Built" means the code path exists; it does not mean it was tested end to end or has real content. Where a conclusion rests on a file name only, it says so. Branch: `design-v4-nusuk` (commit a161018).

Status key: **Built** (code path exists) · **Partial** · **Shell** (UI exists behind an off-by-default flag, no backend) · **Not found** (nothing in the code reviewed; not proof it is absent) · **N/A** (research or business item, not code).

---

## 1. What exists versus "2 mobile + 2 web"

| Surface | Brief | Repo today | Evidence |
|---|---|---|---|
| Web, Arabic learning | Own web app | One web app (Laravel) serving **both** tracks: Pro (Arabic, teal) and Quran (emerald). Same site, same login | `routes/web.php`; `tracks` table; `DemoSeeder` creates `Track::PRO` and `Track::QURAN` |
| Web, Quran learning | Own web app | **No separate web app.** Quran is a track inside the same web app | as above |
| Mobile, Arabic learning | Own mobile app | One Expo app. Can be built as **Lisan Pro** (`academy.lisan.pro`) via `APP_VARIANT=pro` | `mobile/app.config.js`, `scripts/variant.cjs`, `src/lib/variant.ts` |
| Mobile, Quran learning | Own mobile app | The same Expo codebase built as **Lisan Quran** (`academy.lisan.quran`) via `APP_VARIANT=quran`; unset gives one combined app | same files |

**Reading:** the 2 mobile apps are feasible from one codebase (a build variant that locks the track) and are configured but, as far as the code shows, not yet differentiated beyond name, id and accent colour. The **2 web apps do not exist**; there is one web app with two tracks. Both mobile builds and the web share one backend and one database.

Important correction on content: the "Quran app" today is a **Quranic-Arabic course catalogue** (track `quran`, courses on Quranic vocabulary, cohorts, tutors). It is **not** the Quran-reading, recitation and hifz product described in the 1 Dec spec and in the research (reader, tafsir, hifz, tajweed). See section 3.

---

## 2. Brief section 4 and 5.6: audiences and dashboards

| Requirement | Status | Evidence / note |
|---|---|---|
| Roles: learner, teacher, admin | Built | `UserRole`: student, tutor, admin only |
| Parents (supervision, consent, progress) | **Not found** | No parent role, no guardian link, no consent model. Design v2 notes say parent view "waits for G7 (parent accounts and consent)" |
| Islamic scholars as a role | **Not found** | No scholar role or reviewer role |
| Schools, boards, institutions, embassies | **Not found** | No organisation or tenant table. Design notes: embassy portal "waits for G8 (organisations)" |
| Child learner type | Partial | `LearnerType::Child` exists as a label chosen at signup; nothing enforces age, consent or a child-safe mode. `student_profiles.date_of_birth` is a nullable full date (migration 2026_11_29_170000_create_catalog_tables.php line 37) beside `guardian_name`; files 30 and 31 assume year of birth only (see their notes) |
| Teacher dashboard | Partial | `/teach` and `/teach/cohorts/{cohort}` are **read-only**, real data only. No assignments, scores or exports (design notes) |
| Tutor panel (Filament) | Built | Cohorts, live sessions, chat; scoped to the tutor (`TutorScope`) |
| Admin panel (Filament) | Built | Courses, cohorts, lessons, quizzes, dialects, orders, payments, refunds, invoices, users, webhook events, revenue widgets |
| Dashboard metrics table in 5.6 (progress, completion, quiz, exam, strengths, time, attendance, recommendations, class performance, institutional analytics) | Partial | Learner progress, points, level, streak, daily goal and quiz attempts exist. `CohortProgressReport` and `session_attendances` exist for cohorts. Strengths and weaknesses, learning time, recommendations, examinations and institutional analytics: Not found |
| Different experiences for kids, teens, adults | **Shell** | `kids.tsx` exists behind `kids_mode` flag (off), no content, social "Team up" always disabled with a consent notice |
| Men/women specific groups | Not found | none |

## 3. Brief section 5.1: Islamic knowledge and education

| Requirement | Status | Evidence / note |
|---|---|---|
| Quran text in the product | Partial | Tanzil Uthmani import (`QuranImporter`, `quran_ayat`, `quran_surahs`), API `GET v1/quran/surahs` and `v1/quran/ayat`, attribution on `/credits`, verbatim and CC BY 3.0 per `config/quran.php`. Tests: `QuranImportTest`, `QuranApiAndCreditsTest`. **Correction (33 O-037):** the Tanzil data file is NOT in the repo (`database/data/quran/` has only README.md), so the tables are empty until the owner adds it and runs the importer. **Also (33 O-043):** every Quran-track lesson page prints a hard-coded Bismillah and four unreviewed glosses typed into the template |
| Quran reader screen (web) | **Not found** | No reader route or view in `routes/web.php` |
| Quran reader screen (mobile) | **Shell/flag only** | `quran_reader` flag is declared in `features.ts`; no reader route in `mobile/src/app`. Design progress: "09 Quran reader: blocked on the Tanzil import and your decisions" |
| Verse of the day | Partial | `VerseOfTheDay` service on the web home and dashboard only; the mobile app has no verse of the day and calls no Quran endpoint; it shows nothing until the Tanzil file is imported (33 O-041) |
| Quran translations, tafsir, word-by-word | Not found | Not in schema or config |
| Recitation audio, reciters | Not found | none |
| Tajweed learning and assessment | Not found | Design note: tajweed colours off |
| Hifz / memorisation, revision | Not found | none |
| Quranic-Arabic vocabulary courses | Partial | Track "Lisan Quran" with courses/cohorts; seeded demo content uses placeholder material URLs (`example.com`), so **content is demo, not curriculum** |
| Quranic stories, hadith stories, seerah, Khulafa, prophets, comparative religion, social responsibility, fiqh, worship (salah, zakat, hajj), new-Muslim path | **Not found** | No content model or seed for any of these |
| Source traceability per teaching, hadith grading, madhhab classification | Not found | No source or grade fields on lessons/phrases (the Quran text carries Tanzil attribution only) |

## 4. Brief section 5.2: AI-powered learning

| Requirement | Status | Evidence / note |
|---|---|---|
| AI Islamic teacher / assistant | **Shell** | `ai-tutor.tsx` behind `ai_tutor` flag (off). The file says there is no AI backend and shows an honest "not available" state, never invented replies |
| Voice conversations; recitation or pronunciation scoring | **Shell** | `voice_scoring` flag off in `config/lisan.php` and `features.ts`; Speak tab opens listen-and-read mode; "Hold to speak" hidden |
| AI-generated courses / quizzes / assignments with human review | Not found | Content is authored by humans in Filament (Course, Lesson, Quiz resources) |
| Adaptive plans, weakness detection, recommendations | Partial | `LearningPathService` and `enrollments/{id}/path`; sequential unlock; daily goal. No weakness analysis or AI recommendations |
| Escalation from AI to scholar; fatwa gate | Not found | none |
| RAG over authenticated sources | Not found | Only the verbatim Quran table exists as a possible retrieval base |
| Citation checks / string-to-ayah matching | Partial | `QuranMatcher` (matches an arbitrary string to stored ayat, exact and near, with diffs) and `QuranTextNormaliser` exist in `backend/app/Services`. They are not an AI citation verifier but are the natural base for one and for recitation diffing. Read 2026-12-09 |
| Real-time translation | Not found | none |
| Independent learning without a teacher | Partial | Self-paced lessons, phrases and quizzes exist alongside cohort model |

## 5. Brief section 5.3: human teachers and experts

| Requirement | Status | Evidence / note |
|---|---|---|
| Tutor profile, cohorts, assigned tutor | Built | `tutor_profiles`, `cohorts`, tutor panel |
| Scholar/expert registration with credential verification and admin approval | **Not found** | `TutorProfile` exists; no verification, qualification or approval workflow found in the files reviewed (not exhaustively checked) |
| Specialisation by subject, language, fiqh | Not found | Dialect exists; no fiqh or subject tags on experts |
| Live group sessions | Built, high-risk default | `live_sessions`, Jitsi (configurable provider; the default domain is the PUBLIC `meet.jit.si`, `config/lisan.php` lines 78-80, so not acceptable for child sessions, see file 13 gate D), join 10 minutes early, attendance records. Room-security facts (host URL equals join URL, no lobby or token, pre-join disabled, name in URL, link survives the session) are in file 33 s4 and file 08 O-1 |
| On-demand / expert booking, paid consultations | **Shell** | `experts.tsx` behind `expert_booking` flag (off); "no expert data and no payments yet" |
| Text chat with tutor | Built | Conversations, Livewire `ChatRoom`, mobile chat, Reverb real-time optional, polling fallback |
| Human review of AI content, expert performance evaluation | Not found | none |

## 6. Brief section 5.4: LMS

| Requirement | Status | Evidence / note |
|---|---|---|
| Courses, modules, lessons, materials | Built | `courses`, `course_modules`, `lessons`, `course_materials` |
| Cohorts, scheduling, enrolment, payments | Built | `cohorts`, `enrollments`, orders, sandbox gateway behind an Alinma Pay interface |
| Learning objectives, prerequisites | Partial | Sequential unlock only; objectives not confirmed in schema |
| Quizzes with attempts and points | Built | `quizzes`, `quiz_questions`, `quiz_attempts`, `QuizService`; design notes say demo data has no quiz data |
| Assignments, homework, manual grading | **Not found** | none |
| Examinations, transcripts, promotion, academic year, classrooms | Not found | none |
| Attendance | Partial | `session_attendances` for live sessions |
| Certificates | **Partial (stub)** | `certificates` table and model exist; `docs/README.md` (not the stock `backend/README.md`) states the PDF generation is not built |
| Country-specific or school-specific curriculum configuration | Not found | none |
| Standards (LTI, OneRoster, QTI, xAPI, SCORM) | Not found | none |
| Tax invoices (ZATCA phase 1) | Built | PDF invoice with QR; refund with credit note. Phase 2 not built |

## 7. Brief section 5.5: gamification and social learning

| Requirement | Status | Evidence / note |
|---|---|---|
| Points, levels, streaks, leaderboard | Built | `GamificationService`, `point_events`; 10 points per lesson, 100 per level, top 20; leaderboard on web and mobile |
| Streak grace days, daily goal | Built | `streak_grace_uses`, 2 grace days per week, daily goal flag on by default |
| Badges, achievements, missions | Not found | none |
| Educational games, storytelling adventures | Not found | Kids shell has no games |
| Friend challenges, invites, referrals, private groups | **Not found** (kids Team up shell disabled) | none |
| Team, school-vs-school competitions, tournaments, Ramadan challenges, prizes, gifts | Not found | none |
| Safeguards against manipulative mechanics | Partial (by design) | Grace days, no hearts; leaderboard currently public to enrolled users (no age-banding found); listing is ON by default for every learner including children, shown as "First L." and level (33 O-058) |

## 8. Brief section 5.7: language and voice

| Requirement | Status | Evidence / note |
|---|---|---|
| UI languages | Partial | **2** (English, Arabic, full RTL) on web (`lisan.locales`) and mobile (`LOCALES`). Urdu is registered but disabled pending a Nastaliq font decision. Hindi, Bengali, Turkish, Indonesian, Malay, French, Persian: not present |
| Arabic dialects / accents in content | Partial | `dialects` table seeded and `phrase_variants` per dialect; phrase content is **demo-seeded** (`PhraseDemoSeeder`), reviewed-content flag on API |
| Speech-to-text, text-to-speech, pronunciation correction | **Shell** | flag off; no speech service in the backend |
| Offline / low bandwidth | **Shell** | `offline_packs` flag off |
| Voice-first navigation / voice commands | **Shell** | `voice_commands` flag exists, off (screens not confirmed) |
| Accessibility | Partial | Design v2 notes list accessibility pass as open (Phase 7 unchecked): "targets, labels, contrast, focus order" not yet verified |
| Light mode only (plan requirement) | Not met | Dark mode EXISTS in both web and mobile and is to be removed from both when building starts (plan P0-24). Footprint is listed in file 28 section 4: mobile `theme/ThemeProvider.tsx`, `theme/palette.ts` (`darkColors`), `(tabs)/profile.tsx` theme setting; web `resources/css/app.css` (4 dark theme blocks), pre-paint script in `components/layouts/app.blade.php`, `dev/ui-kit.blade.php`, `welcome.blade.php` |
| Originals vs translations vs AI text clearly separated | Partial | AI labelling exists in the AI shell; Quran text is verbatim with attribution |

## 9. Brief sections 6 to 8: authenticity, accreditation, child safety

| Requirement | Status | Evidence / note |
|---|---|---|
| Scholarly advisory board, review workflow, versioning, audit trail, report-incorrect-content, withdrawal | **Not found** | Phrase content has a "reviewed" gate (API serves reviewed content only) and the Arabic glossary check script exists, but there is no scholar role, review log or report-error flow |
| Source and attribution | Partial | Tanzil credit line and `/credits` page |
| Accreditation or board approval evidence | Not found | none; research shows no public approval route in KSA/GCC/Pakistan (file 11) |
| Parental consent, age assurance, child-safe AI, moderated social | Not found (shell only for kids) | Kids shell notes the under-13 consent rule but it is not implemented |
| Role-based access | Built | Panel access by role (`PanelAccessTest`, `TutorScope`); sanctum API auth |
| Chat moderation, reporting, blocking | Not found | chat throttle only |
| Data retention, deletion, privacy settings | Partial | Settings and quiet mode exist; no retention or deletion policy found |
| Secure payments and webhooks | Built | signed routes, webhook events table, throttling |

## 10. Brief sections 10 and 11: architecture components and business model

| Component (brief 10) | Status |
|---|---|
| Islamic Knowledge Engine | Partial (Quran text only) |
| AI Orchestration, RAG | Not found |
| CMS with scholarly approval | Partial (Filament authoring; no approval workflow) |
| LMS | Partial (see section 6) |
| Gamification engine | Built (basic) |
| Voice engine | Not found (flag only) |
| Expert management | Partial (tutors; no verification) |
| Social learning engine | Not found |
| Institutional management | Not found |
| Analytics engine | Partial |
| Accreditation management | Not found |
| Trust and safety engine | Not found |
| Administration portal | Built (Filament admin) |

| Business item (brief 11) | Status |
|---|---|
| Paid cohort courses, VAT, invoices, refunds | Built (sandbox gateway; Alinma Pay credentials pending per `docs/README.md`) |
| Free tier, family plans, school licensing, scholarships, sponsorship, donations | Not found (`docs/README.md`: pricing shows real course fees, no Free/Plus) |

---

## 11. Headline comparison

| Area | Brief asks for | Today |
|---|---|---|
| Surfaces | 2 mobile + 2 web | 1 web (two tracks) + 1 mobile codebase buildable as 2 variants |
| Quran product | Reader, recitation, hifz, tajweed, tafsir, stories, hadith, seerah | Quran importer and API built but **no Quran text in the repo**; **no reader UI**; Quranic-Arabic courses only (demo content) |
| Arabic product | Spoken Arabic in many accents with speech feedback | Phrase listen-and-read lessons with dialect variants (demo content); speech scoring off; 2 UI languages |
| AI | Grounded Islamic teacher, AI course generation | Shell only, no AI backend |
| Human experts | Registered, verified, bookable | Tutors and live sessions work; verification and booking not built |
| LMS and institutions | Assignments, exams, certificates, schools, boards | Courses, cohorts, quizzes, attendance; certificates stub; no schools or parents |
| Gamification and social | Competitions, referrals, prizes | Points, levels, streaks, leaderboard only |
| Safety and governance | Consent, moderation, scholar review, audit | Role-based access only; consent and moderation not built |
| Accreditation | Country-ready | Not started (research only) |

## 12. What this means for the status you give your manager

1. Say plainly that the current build is the **Arabic-learning platform MVP plus a Quran track**, not the unified Islamic learning platform in the brief.
2. The **strongest built areas** are: catalogue and cohorts, payments and ZATCA invoices, live sessions, tutor and admin panels, chat, points/streak/leaderboard, English and Arabic RTL, the Quran text importer and API, and the design system.
3. The **biggest gaps against the brief**: Quran reader and recitation, all new Islamic content areas, AI (grounded teacher and review pipeline), parents, schools and boards, assignments and exams, certificates, safe social features and competitions, scholar governance, speech features, and languages beyond English and Arabic.
4. Several of these are already planned as flagged shells (AI tutor, experts, kids, voice scoring, offline packs, Quran reader). They are honest placeholders, not working features.

## 13. Not checked

Real-device behaviour, test results, seeded counts of courses and phrases, whether tutor approval exists beyond the admin panel, whether `voice_commands` has any screen, the Android/iOS build of each variant, and every Blade view in detail. Run the test suite and one walkthrough per surface before quoting any "Built" line externally.

## Change log
- 2026-12-09 (R-06, R-10): added QuranMatcher and QuranTextNormaliser as Partial string-to-ayah matching; noted dark-mode footprint (light mode only is the plan); noted `student_profiles.date_of_birth` (nullable full date) and `guardian_name`; named `docs/README.md` as the README source; Jitsi default is the public instance. No status downgraded or upgraded without a code read.
- 2026-12-09 (from file 33 s7): Quran data file absent (tables empty); verse of the day is web-only and empty until import; hard-coded Bismillah on Quran lesson pages; live sessions marked "Built, high-risk default"; leaderboard default-on for children. Further corrections recorded in file 33 s7 and not repeated here: `date_of_birth` is never written by any form or API; a reviewer gate exists (`is_content_reviewer` plus a database CHECK for phrases), so "no reviewer role" means no scholar workflow, not no gate; mobile variants differ only by the five `LOCKED_TRACK` uses and have no EAS config or per-app assets; Pro track slug is `professionals` and its logo colour is indigo while UI chips are teal; 176 test methods in 20 files, none for mobile; API tokens never expire and there is no password reset or email verification; `recording_url` is a pasted link; certificates have no issuing code at all.
