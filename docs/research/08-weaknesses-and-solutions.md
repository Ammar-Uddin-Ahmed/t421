# 08 - Identified weaknesses and proposed solutions (merged, draft v1, 2026-12-09)

Structure: 2 web + 2 mobile apps (Quran, Arabic) on one shared platform. This merges the weaknesses of the Quran reference apps (02a s5, W1-W19), the Arabic reference apps (02b s7), and **our own build** (files 19 and 33). Every weakness has a proposed fix or a documented trade-off. Severity is a proposal for owner review: High = blocks a release gate (child safety, authenticity, privacy); Medium = material gap; Low = polish. Statuses and evidence are those of the source files.

## 1. Our own build (found in the code; no code has been changed)

| ID | Weakness | Sev | Evidence | Proposed fix | Trade-off / dependency |
|---|---|---|---|---|---|
| O-1 | **Live sessions default to the public Jitsi instance** `meet.jit.si` (`backend/config/lisan.php` lines 78-80, `JITSI_DOMAIN` default) | **High (child safety)** | `config/lisan.php:77-80`; `LiveSessionService.php:100-124` (read again 2026-12-09); file 33 s4. Facts: room name `Lisan-<CourseSlug>-<sessionId>-<6 random lowercase characters>`, so only 6 characters are secret; `host_url` is the same URL as `join_url`; no lobby, password, JWT or moderator token, so on the public instance the first person in becomes moderator; `prejoinPageEnabled=false` skips the pre-join screen and the learner's full name is put in the URL; the app checks enrolment and a join window (10 minutes before start to scheduled end), but the URL itself is a bearer link that can be forwarded and still works after the session ends; no guardian link, no recording consent; no test covers room security | Replace with **self-hosted or access-controlled video** and **guardian-controlled sessions** (see section 2) | Operations cost and DPA work if self-hosted; vendor DPA and jurisdiction if contracted |
| O-2 | No parent or guardian role, no child-guardian link, no consent record. `LearnerType::Child` is only a label | High | file 19 s2 | Phase 1 slice: guardian-child model, versioned consent covering both apps, withdrawal | Needs counsel-approved consent method per market (file 13 s3) |
| O-3 | No organisations, classes for schools, boards or embassies | High for institutions | file 19 s2 | Phase 8: organisations, classes, roster, SSO; LTI 1.3 as tool provider first (file 22) | Standards certification is later; Saudi Noor/Madrasati integration not publicly documented |
| O-4 | No scholar or reviewer role, review log, versioning, report-error flow, withdrawal | High (authenticity gate) | file 19 s9 | Phase 2: custom approval states plus audit log (file 14: no ready Filament workflow found) | Blocked on the scholarly board being appointed |
| O-5 | No Quran reader on web or mobile; the `quran_reader` flag has no screen; "Quran" track is a course catalogue | High (product gap) | file 19 s3 | Slice: reader (Arabic text only, Tanzil, attribution) behind a flag that stays off in every release | Translations, tafsir, audio wait for written licences |
| O-6 | AI tutor, expert booking, kids mode, voice scoring, offline packs exist only as flagged shells with no backend | Medium | file 19 s4, s5, s8 | Build each behind its release gates; keep shells honest (no invented replies) | Each depends on corpus, board, licences or counsel |
| O-7 | Content is seeded demo content (placeholder material URLs, no real curriculum, no quiz data in the demo) | Medium | files 19, 33 | Content plan per accent and per course, reviewed before publish | Reviewer capacity is a cost driver (file 15) |
| O-8 | Only English and Arabic; Urdu disabled; no Indonesian or Turkish | Medium | file 03 s2 | Add Urdu (needs Nastaliq font decision), then Indonesian and Turkish | Translator review per language; demand data for others |
| O-9 | Assignments, exams, transcripts, academic year absent; certificates table has no PDF generation | Medium | file 19 s6 | Phase 8; Open Badges 3.0 first (file 22) | Never issue "ijazah" or claim accreditation from software (file 04) |
| O-10 | Leaderboard listing is ON by default (`show_on_leaderboard` default true) for every learner including children, shown as "First L." with level; no age-banding. Chat has participant checks and throttling only: no report, block, keyword filter, deletion or retention rule; direct learner-tutor threads have no guardian visibility | High for children | file 33 O-058, O-067, O-069, s4 | Opt-in, class-scoped and anonymised leaderboards; moderation and reporting; no public child identity | Per-app leaderboards, shared XP (owner decision) |
| O-11 | `student_profiles.date_of_birth` is a nullable full date, but no form, API or seeder writes it, so the platform has no age signal at all; a child can register alone with no age gate, consent or guardian link | High (age assurance; was Medium) | file 33 O-007, s4 | Counsel to decide year of birth or age band only (files 30, 31) | Age-based consent logic needs reliable age |
| O-12 | Dark mode code in web and mobile although light only is the decision | Low | file 28 s4 | Remove as a separate task when building starts | Changes the theme API; small and low risk |
| O-13 | Accessibility pass not completed (targets, labels, contrast, focus) | Medium | docs/design-v2/PROGRESS.md Phase 7 unchecked | WCAG 2.2 AA audit as a Phase 1 gate | |
| O-14 | Quran matcher and normaliser exist but are not exposed as citation or recitation checks | Low (opportunity) | file 19 (R-10) | Use as the base for citation verification and recitation diffing | Not an AI verifier by itself |
| O-15 | 176 backend test methods in 20 files exist (Quran import/API, payments, gamification, learning, panels), but none were run; there are no mobile tests and no test for child accounts or live-room security | Info | file 33 s2.12 | Run suite before quoting "Built" externally | Running tests may touch the dev database; use a test DB |

| O-16 | Every Quran-track lesson page prints a hard-coded Bismillah and four word glosses typed into the template, not taken from the imported Tanzil text, and the glosses are unreviewed | High (authenticity gate) | `resources/views/learn/lesson.blade.php:25-31`; file 33 O-043 | Remove the typed text; render Quran text only from the imported, verbatim table with attribution; glosses only after review | None; small change when building starts |
| O-17 | The Tanzil data file is not in the repo, so the Quran tables are empty; the verse of the day shows nothing and the Quran API returns empty | Medium | `database/data/quran/` has only README.md; file 33 O-037, O-041 | Owner adds the Tanzil file with checksum and runs the existing importer (verbatim, CC BY 3.0 attribution) | Licence terms already checked (file 06) |
| O-18 | API tokens never expire (`sanctum.expiration = null`); no password reset or email verification on any surface | High (account security) | `config/sanctum.php:53`; file 33 O-004, O-008 | Expiring, revocable tokens; reset and verification flows; device list | Mobile re-login UX |
| O-19 | The two mobile builds are not separate products (name, id, icon colour, one tile differ) and the backend does not enforce the app's track; the Quran build has no Quran screen | Medium (product gap) | `mobile/app.config.js`, `src/lib/variant.ts`; file 33 s1.2 | App profile per app, enforced by the backend (plan 20) | Store assets and EAS config needed per app |
| O-20 | Staff-entered `video_url` is rendered as an iframe from any host, and `recording_url` can point to any host | Medium (child safety, content) | `learn/lesson.blade.php:14`; `LiveSessionResource.php:104,139-142`; file 33 s4 | Allow-list of approved video and recording hosts | Content team workflow |
| O-21 | Placeholder business data: seller VAT `300000000000003` and CR `1010000000` in invoices; all demo users share the password `password` | Medium (must not ship) | `config/lisan.php:49-55`; `DemoSeeder.php`; file 33 s3 | Release checklist blocks placeholder seller data and demo seeds in production | None |

All rows were checked against file 33; O-1 facts were also re-read in the code on 2026-12-09.

## 2. Proposed fix for O-1 (live sessions and children): options, not a decision

Goal: no child ever joins a video room that is public, guessable or unmoderated. **No code change is made yet.**

**The agreed-design draft is now [34-live-video-fix-design.md](34-live-video-fix-design.md)** (single-use expiring links, lobby, no personal data in links, guardian-controlled sessions, and the quickest safe step for today). Phase 1 waits for owner agreement on it.

| Control | Proposal |
|---|---|
| Hosting | **Option A, self-hosted Jitsi** with token (JWT) authentication, TURN, region pinned to the market. **Option B, contracted provider** (for example a hosted Jitsi or Daily-class provider) with a signed DPA and room tokens. Choose after the cost and residency check (files 13 s4, 15, 14) |
| Room access | Unguessable per-session room names; join only with a short-lived signed token issued by the platform; lobby with the host admitting participants; no anonymous joins |
| Guardian control | Under-13 learners join only if the guardian has enabled sessions for that child and (for 1:1 sessions with an adult teacher or scholar) the guardian can see or sit in; class sessions led by a verified teacher with a roster |
| Verified hosts | Only registered, admin-approved teachers or scholars can host (see governance, file 10); host identity shown to the learner and guardian |
| Recording | **Off by default**; if enabled, consent, retention schedule and deletion per file 13 s5 |
| Reporting | In-session report button; moderator removal; incident log and escalation path |
| Chat and screen share | Disabled for children by default; text chat only inside moderated class contexts |
| Data | No analytics SDKs from the provider in child accounts; list of subprocessors published |
| Release gate | Child-safety gate D in file 13 must pass before any live session with a child is released |

Trade-offs: self-hosting adds operations, TURN bandwidth and monitoring cost (file 14, 15 have no sized figure); a contracted provider adds vendor risk and cross-border processing (file 13 s4). Guardian-controlled sessions add friction but are the safer default for under-13s.

## 3. Quran reference apps (from 02a s5, W1-W19)

| ID | Weakness (app) | Type | Proposed fix |
|---|---|---|---|
| Q-1 (W1) | No automatic tajweed feedback anywhere | Functional | Ship word-level hifz checking first; tajweed scoring as a research track with a human-labelled test set and teacher review; label as guidance, never a ruling; no scoring for young children until validated |
| Q-2 (W2) | Cost barrier (Tarteel $99/yr, Learn Quran Tajwid tiers, Quranly lifetime up to $199.99) | Business | Free core, transparent tiers, scholarship path; results never paywalled |
| Q-3 (W3) | Quiz results paywalled (Learn Quran Tajwid) | UX | Always show results; gate only extras |
| Q-4 (W4) | Ads, including inappropriate ads, in a learning app used by children; Adnan Android may use ad SDKs (tracker) | Child safety | No third-party ad SDKs in child accounts; published SDK list |
| Q-5 (W5) | Recordings used for AI training (Tarteel), opt-out only; no under-13 policy found | Privacy | Opt-in only; no training on child audio; retention limit; consent statement |
| Q-6 (W6) | Internet required for recitation checking (Tarteel) | Technical | Hybrid or on-device engine with offline fallback |
| Q-7 (W7) | False or missed mistakes; naive diffing over-flags | Technical | Confidence thresholds, "uncertain" state, dispute option, calibration against labelled data |
| Q-8 (W8) | Fragile streaks (resets, login-dependent protection) | UX | Server-side streaks, grace days (already built: 2 per week), hideable streaks, restore tool |
| Q-9 (W9) | Last-read and search reliability (Greentech) | Technical | Tested last-read persistence and sync |
| Q-10 (W10) | Four of five do not disclose their Quran text source | Trust | Name the source, version and attribution; error-report channel |
| Q-11 (W11) | Scholarly claims without names (Learn Quran Tajwid) | Trust | Publish named reviewers and a review log; separate "human-reviewed" from "endorsed" |
| Q-12 (W12) | No madhhab or riwaya statement anywhere | Religious | State riwaya (for example Hafs); four Sunni schools side by side; Ja'fari only once Ja'fari scholars sit on the board; no single view as universal |
| Q-13 (W13) | Few UI languages in kid and habit apps | Reach | EN, AR, UR, then ID and TR |
| Q-14 (W14) | Large download, stale iOS release (Adnan) | Technical | On-demand content packs; regular release cadence |
| Q-15 (W15) | No teacher, class or school tools in any of the five | Institutional | Teacher dashboard, class codes, assignments, reports with guardian consent |
| Q-16 (W16) | Accessibility undocumented | UX | WCAG 2.2 AA design and published statement |
| Q-17 (W17) | No web app found for any of the five | Platform | Web parity for both apps |
| Q-18 (W18) | Unlock and payment errors, translation errors (Quranly) | Technical | Tested restore-purchase flow; translation QA with attribution |
| Q-19 (W19) | Crashes, video freeze, restore failures, partial offline (Learn Quran Tajwid) | Technical | Offline lesson packs; robust purchase restore |

## 4. Arabic reference apps (from 02b s7)

| ID | Weakness | Proposed fix |
|---|---|---|
| A-1 | Saudi and Gulf coverage thin and unreviewed | Saudi and Gulf first, with named native reviewers per accent and per-item "reviewed by, date" |
| A-2 | Duolingo and Mondly teach MSA; learners cannot converse | Speak-first; accent chosen at onboarding; MSA optional |
| A-3 | Speech recognition finicky, gated or unproven per accent | Publish per-accent accuracy on our own test set; free attempts; show confidence, not hard pass or fail |
| A-4 | Beginners lost without translation, or assumed script knowledge | Translation and transliteration toggle; skippable script on-ramp |
| A-5 | English-only UI in some apps | UI in the owner's language order; full RTL and LTR |
| A-6 | Bugs and unanswered reports in small apps | Staged releases, in-app report button, public fix status |
| A-7 | Privacy: audio collected and linked to identity; tracking in labels | No tracking SDKs for minors; audio retention off by default; written data policy per school or embassy tenant |
| A-8 | No verified school, embassy or classroom tooling in any of the 8 | Tenant admin with rosters, cohorts, accent presets, reports; pilot before claiming |
| A-9 | Live practice only at Arabius, unclear price | Optional human sessions with published pricing |
| A-10 | Accessibility not declared by any developer | Declare and test features |
| A-11 | Gamification pressure (compulsion) | Gentle streaks with grace days; no loss-aversion hearts for children |
| A-12 | Content depth shallow (Duolingo about A1-A2; Pimsleur Egyptian one level) | Published syllabus per accent mapped to CEFR |

## 5. Shared and cross-cutting weaknesses

| ID | Weakness | Proposed fix | Dependency |
|---|---|---|---|
| S-1 | No competitor shows a named scholar review process | Named board, review log, versioned content | Owner appoints board |
| S-2 | AI answers can fabricate or favour fluency over citation (file 05) | Retrieval-first; verbatim quotes from the database; citations verified in code; abstain; fatwa-type questions to a human; AI labelled | Approved corpus (P0-05) |
| S-3 | Content licences can be revoked or bar model use (Quran Foundation) | Licence register; keep QF content out of evaluation, training and embedding stores; prefer sources verified one by one | File 26; written licences |
| S-4 | Arabic child-speech data is scarce | No automated scoring for young children; collect only consented data | Counsel and board |
| S-5 | Gamification evidence on children is thin; open social features are risky | Adult-controlled groups; referral by guardian approval; aggregate class scores; digital rewards only | File 12 |
| S-6 | Accreditation routes are not public in KSA, GCC, Pakistan | Direct markets first; partnerships later; per-country configuration | File 11 |

## 6. Not verified here
The behaviour of any competitor app in use; Android evidence; live-session facts about our own room naming and access control (pending file 33); sized cost of self-hosted video.

References: files 02a, 02b, 13, 14, 15, 19, 22, 26, 32 and the bibliography (file 18).

## Change log
- 2026-12-09: O-1 evidence replaced with the room-name and access-control facts from file 33 and the code; O-10, O-11 (raised to High), O-15 updated; O-16 to O-21 added from file 33.
- 2026-12-09: pointer to the fix design in file 34.
