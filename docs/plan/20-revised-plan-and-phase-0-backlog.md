# 20 - Revised plan and Phase 0 backlog (v2, owner approvals recorded 2026-12-09; no implementation started)

Date: 2026-12-09. Supersedes the earlier plan. Structure reminder: **2 mobile apps and 2 web apps (Quran learning, Arabic learning)** on one shared platform.

## 1. Codebase reconciliation (your change 1)

**What I inspected.** `c:\laragon\www\t421` (git remote `Ammar-Uddin-Ahmed/t421`), every other folder in `c:\laragon\www`, git worktrees, and all local and remote-tracking branches.

| Finding | Evidence |
|---|---|
| `t421` holds **one Laravel backend** (`backend/`) and **one Expo app** (`mobile/`) | folder listing, `routes/web.php`, `routes/api.php`, `mobile/package.json` |
| Web: **one site serving two tracks** (Pro = Arabic, Quran), not two web apps | `tracks` table, `Track::PRO` / `Track::QURAN` |
| Mobile: one codebase that can be built as **Lisan Pro** or **Lisan Quran** | `mobile/app.config.js`, `scripts/variant.cjs`, `src/lib/variant.ts` |
| All branches (`design-v2`, `v3`, `v4-nusuk`, `phase-1/2/3`) are the same repo, not other apps | `git branch -a`, `git worktree list` |
| Other folders under `c:\laragon\www` are unrelated projects (Fandaqah-EMS, control, fandaqah, fandaqah_api, ps5-web-rnd, GestureControl); none mention Quran, Lisan or tajweed | file search |
| GitHub account could not be listed (`gh` is not installed here) | tool missing |

**Conclusion (confirmed by owner, 2026-12-09):** the structure is **2 web apps (Arabic, Quran) and 2 mobile apps (Arabic, Quran)**, matching the two tracks and two build variants already in `t421`. `t421` is the seed of the shared platform. **P0-01 is closed** unless other repos are found later; if they are, it reopens and the findings merge into the feature table.

## 2. Structure: one platform, two branded front ends (your change 2)

```
                    Quran web      Arabic web      Quran mobile      Arabic mobile
                        \             |                |               /
                         +------ app profile (brand, enabled modules, tracks, locales) ------+
                                              |
                +-----------------------------+-----------------------------+
                |                  SHARED PLATFORM (one backend)            |
                | Identity and roles | Guardian-child and consent | Orgs/classes |
                | LMS and assessment | Gamification | Experts and live | Payments |
                | Content/CMS and review workflow | Notifications | Analytics      |
                | Trust and safety | Admin (Filament)                          |
                +-----------------------------+-----------------------------+
                                              |
                  Separate services: AI/RAG service, Speech/voice service, Approved-source corpus
```

**A feature lives once.** Each module is built once in the platform. An **app profile** (a config record per app: Quran, Arabic) says which modules show, which tracks and content scopes apply, default locales, theme and store ids. Front ends only decide layout and branding.

| Feature | Built once in | Quran app | Arabic app |
|---|---|---|---|
| Account, parent-child link, consent | Identity and consent | yes | yes |
| Classes, teachers, assignments, exams, certificates | LMS | yes | yes |
| XP, streaks, badges, competitions | Gamification | yes | yes |
| Experts, booking, live sessions, paid sessions | Experts and payments | yes | yes |
| AI teacher and course drafting | AI service | Quran/Islamic corpus | accent corpus |
| Speech scoring | Speech service, two engines behind one interface | recitation engine | accent engine |
| Quran reader, tajweed, hifz | Quran module | **only** | no (word links) |
| Accent courses, placement, conversation | Arabic module | no | **only** |
| Islamic stories, seerah, hadith, comparative religion | Content module | yes | optional |

**Approved:** one account and **shared XP across both apps**, with **progress and leaderboards kept per app**. The consent text and privacy notice must therefore cover both apps (P0-09).

## 3. Revised phases

| Phase | Name | Notes |
|---|---|---|
| **0** | **Research and feasibility** (runs first, alongside the slice) | Section 5 backlog. Includes accreditation, compliance, costs, corpus licences, build-versus-buy, codebase audit |
| **1** | **Vertical slice** (your decision 10) | Guardian-child model and consent, Quran reader, one portal, end to end. Section 4 |
| 2 | Approved-source corpus and review workflow | Corpus ingestion with licence, grade, source and version per item; scholar approval workflow in the CMS. Starts after the board exists. **Also the lesson player (F-105)** for both apps: video with chapters, transcript, captions, vocabulary, exercises, resume; not religious, so its code is not blocked by the board, its content is (Wave 2, section 15) |
| 3 | Quran learning depth | Translations, tafsir, audio, hifz, tajweed course, kid reader, offline and low-bandwidth packs. Each source only after its licence is in writing |
| 4 | Arabic app and speech service | Accent courses, placement, spaced repetition, speech service as a **separate service**, offline packs |
| 5 | New Islamic content | Stories, hadith by stories, seerah, Khulafa, prophets, comparative religion, social responsibilities, worship, fiqh side by side, new-Muslim path. Only through the review pipeline |
| 6 | AI service (separate) | RAG over the corpus, citation verification, explain-and-cite only, escalation to scholars, AI drafting for courses and quizzes (human review required) |
| 7 | Experts, live sessions, payments | Registration, credential check, admin approval, specialisation by subject, language and madhhab, scheduling, **payments for paid sessions** (payouts, tax, refunds) |
| 8 | LMS and institutions | Assignments, exams, grading, attendance, transcripts, certificates, academic year, per-country curriculum configuration (from Phase 0 roadmap), **LTI 1.3, OneRoster, xAPI** |
| 9 | Gamification and social | Digital rewards only; referral by guardian approval; moderated groups; no gambling-like mechanics |
| 10 | Hardening and launch | Release-gate audits, pilot schools, accreditation applications (only on your approval) |

**Cross-cutting, in every phase:** compliance gates (COPPA, GDPR, UK Children's Code, Saudi PDPL, data residency, retention and deletion), offline and low-bandwidth design, accessibility, tests and a clean tree.

## 4. Phase 1 vertical slice (definition, for approval)

**Goal:** one real path through the whole stack.

1. A **parent** registers and creates a **child profile** (age band recorded).
2. **Verifiable consent** is captured and stored with timestamp and version; withdrawing consent works.
3. The child opens the **Quran app shell** (web and mobile), **light mode only**, using the original design in P0-24.
4. The child opens the **Quran reader** (Arabic text from the existing Tanzil import, verbatim, attribution visible, last-read saved).
5. A **progress event** is recorded.
6. The parent sees it in the **parent portal** (the one portal in the slice).

**In the slice:** guardian-child model, consent (text and privacy notice covering both apps), roles and permissions for parent and child, Quran reader (text only), parent portal (progress, consent management), app profile mechanism. **Out of the slice:** translations, tafsir, audio, tajweed, hifz, AI, experts, LMS, social features, other portals.

**Tension to resolve (your decisions 5 and 6).** You said nothing religious is built until the board exists, and licences must be in writing. The reader displays Quran text. **Approved handling:** the reader is built **behind a flag that stays off in every release**, uses **only the Tanzil text, verbatim, with attribution**, and gets no translations, tafsir or audio until each licence is in writing.

## 5. Phase 0 backlog (your change 3, 4, 6, 7)

Status key: **Draft exists** = in `docs/research/`, partly verified. **Not started.** Owner: me, you, or board.

| ID | Task | Output | Depends on | Status | Owner |
|---|---|---|---|---|---|
| P0-01 | Codebase reconciliation | Inventory (file 19) | none | **Closed** (owner confirmed `t421` is the seed; reopen only if other repos appear) | me |
| P0-02 | Competitive and feature analysis of both existing apps, with evidence | Verified analysis | P0-01 | Done as draft: 02a, 02b (reference apps) and 33 (our own apps, read from the code; tests read, not run) | me |
| P0-03 | Islamic LLM and AI platform directory by madhhab: accreditation, endorsement, human-reviewed, vendor claim kept separate; gaps explicit; availability and pricing | Directory | none | Draft exists (05), gaps remain | me |
| P0-04 | Authenticated knowledge-source directory with licences in writing | Directory plus licence register | none | Draft exists (06); Sunnah.com, Dorar, KFGQPC unread | me, you |
| P0-05 | **Corpus start:** choose approved sources (text, hadith grading, tafsir), record licence and grading for each, define ingestion format | Corpus spec and licence register | P0-04, board | Not started | me, board |
| P0-06 | Master feature table, one feature per row, evidence referenced, App 1 and App 2 columns from real code | Table | P0-01, P0-02 | Done as draft: 07 'Our build' column rebuilt from file 33 with row references; new rows F-100 to F-104; priorities still need owner approval | me |
| P0-07 | **Accreditation roadmap:** KSA, GCC, Pakistan, Malaysia, Indonesia, UK, US (authority, process, cost, dependencies, blockers) | Roadmap | none | Draft exists (11), costs "not publicly stated" | me |
| P0-08 | Curriculum configuration requirements derived from P0-07 | Config spec for per-country curricula | P0-07 | Draft exists (file 24); authority questions Unverified | me |
| P0-09 | **Compliance matrix:** COPPA, GDPR, UK Children's Code, Saudi PDPL, residency, retention, deletion, plus UAE, India, Indonesia, Malaysia. **Add:** (a) the **consent-verification method** per market (what counts as verifiable parental consent, options and their costs and risks); (b) a **children's data protection impact assessment (DPIA)**; (c) consent text and privacy notice covering **both apps** with one account and shared XP | Matrix, gate checklist, consent-method options, DPIA, draft notice | none | Draft exists (file 13 with consent methods per market, file 30 DPIA draft, file 31 consent and notice draft); partly verified; counsel review needed | me, counsel |
| P0-10 | Data residency and hosting options per market | Options and constraints | P0-09 | Draft exists (file 13 s4); regions mostly Unverified | me |
| P0-11 | **Cost model:** AI, voice, hosting, scholarly review, human teaching, payments, in **three labelled scenarios (small, medium, large)**; every number marked as an assumption or as sourced | Model | none | Draft exists (file 15, three scenarios; arithmetic re-checked; all usage inputs are assumptions) | me |
| P0-12 | Scenario assumptions (users, usage, sessions) written down as labelled assumptions; replaced later when decision 9 is made | Assumption sheet | P0-11 | Draft exists (file 15 s3); **does not wait for decision 9** | me |
| P0-13 | **Stack feasibility and build-versus-buy:** Laravel, Postgres, Filament, Expo against the requirements; AI and voice as a separate service | Decision memo | P0-06 | Draft exists (file 14 memo, recommendation for approval); vendor claims partly Unverified | me |
| P0-14 | **Quran Foundation terms check:** does the ban on training or evaluating models apply to our recitation scoring and answer-quality testing? Prefer sources with no such limit; do not use its content for evaluation sets without written permission | Written finding and recommendation | none | Draft exists (file 26): fine-tuning and evaluation clearly inside the ban; scoring and RAG ambiguous; counsel to confirm | me, counsel |
| P0-15 | Written licences, **only for sources the slice or Phase 3 will use**. I may contact licence holders **only after you approve each message**; no commitments, no payments | Licence register; **draft messages for approval (not sent)** | P0-04 | Drafts exist (file 27), **not sent**; waiting for your approval per message | you approve, me |
| P0-16 | LMS standards scope: LTI 1.3, OneRoster, xAPI, QTI, Open Badges | Standards matrix | P0-07 | Draft exists (file 22) | me |
| P0-17 | Offline and low-bandwidth design (data to cache, pack sizes, sync, conflicts) | Design note | P0-13 | Draft exists (file 23); Tanzil size not yet measured | me |
| P0-18 | Payments for paid sessions: marketplace model, payouts, tax, refunds, gateway coverage in target markets | Design and options | P0-11 | Draft exists (file 21); tax and payout rails Partially verified or Unverified; app-store rule on paid live sessions unresolved | me |
| P0-19 | Scholarly board: charter, selection criteria, madhhab balance, independent chair, publication, review procedure | Charter | you appoint | On hold. Selection criteria drafted for owner review (file 35); board and chair not chosen | you, board |
| P0-20 | Content policy: Prophet and Companion depiction, differences of opinion shown side by side, AI limits | Policy | P0-19 | Not started | board |
| P0-21 | Research register: every claim, source, status (Verified, Partially, Unverified), assumptions; after 3 failed attempts mark Unverified | Register file | all | Draft exists (file 29: 176 claims, 40 assumptions, 24 unverified-after-retries, 35 inconsistencies listed) | me |
| P0-22 | Consolidate and clean the second-pass sections in files 05, 06, 11, 13 | Clean files | none | Done for 05, 06, 11, 13, 15, 14 (change logs at the end of each) | me |
| P0-23 | Independent completeness and evidence review by a fresh reviewer | Review report | P0-21 | Done (file 32: 3 High, 8 Medium, 12 Low); High fixed, Medium and Low in an edit pass | me, reviewer |
| P0-24 | Design intake from the **approved Lisan mobile Home redesign (Dec 7)** and the **Lisan Design Showcase**: extract tokens, components, screens; **light mode only** (dark mode to be removed from web and mobile when building starts) | Design inventory | none | Done (file 28). **Owner decision: the approved Dec 7 emerald Home design; light mode only** | me |

**Phase 0 exit gate (reduced):** every row has evidence or an explicit "Unverified" with the evidence gap recorded; the board exists; written licences exist for any source the slice or Phase 3 will use; the compliance additions in P0-09 are complete. **Real values for markets, pilot schools, team size and target date are NOT required**; the cost model uses the three labelled scenarios.

## 6. Coverage check (all brief sections)

| Brief section | Covered by |
|---|---|
| 1 Objective | Sections 2, 3 |
| 2 Competitive analysis | P0-01, P0-02 |
| 3 Islamic LLMs and sources | P0-03, P0-04, P0-05, P0-14, P0-15; Phase 6 |
| 4 Audiences | Phase 1 (parent), Phase 8 (teachers, schools), Phases 3 to 5 (kids, teens, adults, new Muslims) |
| 5.1 Knowledge and education | Phases 3, 5 |
| 5.2 AI learning | Phase 6 |
| 5.3 Experts | Phase 7 |
| 5.4 LMS | Phase 8 |
| 5.5 Gamification | Phase 9 |
| 5.6 Tracking dashboards | Phase 1 (parent portal), Phase 8 (teacher, institution) |
| 5.7 Languages and voice | Phase 1 framework (English, Arabic; then Urdu, Indonesian, Turkish), Phase 4 speech |
| 5.8 UI/UX | Phase 1 onward, using your original design |
| 6 Authenticity and governance | P0-19, P0-20; Phases 2, 5, 6 |
| 7 Accreditation | P0-07, P0-08; Phase 8, Phase 10 |
| 8 Child safety and privacy | P0-09, P0-10; Phase 1 gates; every phase |
| 9 Master feature table | P0-06 |
| 10 Architecture | P0-13, P0-17, section 2 |
| 11 Business model and costs | P0-11, P0-12, P0-18 |
| 12 Execution loop (verification) | P0-21, P0-22, P0-23 |
| 13 Deliverables 01 to 18 | Index and status in file 00 s3. Not yet standalone documents: 03, 08, 09, 10; 16 is this plan; 18 is the per-file lists plus the register (file 29) |
| 14 Acceptance and stop conditions | Phase 0 exit gate |

## 7. Decisions recorded and what is still blank

| # | Decision | State |
|---|---|---|
| 1 | Stack approved only after P0-13; AI and voice a separate service | Recorded |
| 2 | Your original design, no mockup stage, **light mode only** | Recorded: **the approved Dec 7 emerald Home design** is the direction; Showcase V4 night and sage themes are not used (P0-24) |
| 3 | English, Arabic, then Urdu, then Indonesian and Turkish; others by demand data | Recorded; Urdu needs a Nastaliq font choice |
| 4 | Hanafi, Shafi'i, Maliki, Hanbali at launch, side by side; Ja'fari only with Ja'fari scholars on the board | Recorded |
| 5 | Named multi-madhhab board, independent chair, appointed by you, published; nothing religious built before | Recorded; reader slice resolved: built behind a flag that stays off in every release (section 4) |
| 6 | Licences in writing; check Quran Foundation ban | Recorded as P0-14 and P0-15 |
| 7 | AI explains and cites approved content only; personal fatwa-type questions go to a human scholar | Recorded |
| 8 | Digital rewards only until counsel reviews each market | Recorded |
| 9 | First markets, pilot schools, team size, target date | **Not decided; work does not wait.** Cost model uses small, medium, large scenarios |
| 10 | First slice: Phase 1 plus Quran app shell, Phase 0 alongside | Recorded |

## 8. Rules kept
Release gates; no invented religious content; no fabricated references; no speech scoring for young children until validated; tests and a clean tree each phase.

## 9. Status of owner inputs (2026-12-09)
Closed: other repos (P0-01); design direction (Dec 7 emerald Home, light only); reader behind an off flag; one account with shared XP; contact rule for licence holders (approval per message, no commitments or payments); decision 9 no longer blocks anything.
**Backlog approved by the owner (2026-12-09), with one condition:** Phase 1 does not start until the live-video fix design ([34](../research/34-live-video-fix-design.md)) is agreed by the owner.
**Superseded 2026-12-09 by section 12:** the join-flow design in file 34 is confirmed and Phase 1 is unblocked.

## 10. Additional owner decisions (2026-12-09, after the independent review)
- **Child safety:** the public `meet.jit.si` default for live sessions is a **High** child-safety issue. Proposed fix (no code change yet): self-hosted or access-controlled video with guardian-controlled sessions; documented in the weaknesses document (08) and as a release gate in file 13.
- **Cost:** keep small, medium and large scenarios; every number labelled an assumption while decision 9 is undecided.
- **Still open, not blocking Phase 0 desk work:** scholarly board and independent chair (the owner will name them; P0-05 and P0-20 on hold); licence messages in file 27 (the owner is reviewing; none sent); backlog approval after the edit pass and the four merged documents.
- **Do not:** start Phase 1; contact anyone outside this repo; push anything.

## 11. Owner decisions (2026-12-09, after file 33)
1. **Backlog approved** with the condition above (live-video fix design agreed first). Design drafted in file 34; no code changed.
2. **Live sessions today:** the owner's message left blank whether real children use live sessions now. File 34 s9 lists the quickest safe step (cancel sessions; `LIVE_PROVIDER=external`) for the owner to apply if they do. Nothing was changed.
3. **Board:** not chosen; P0-05, P0-19, P0-20 on hold. Selection criteria drafted (file 35).
4. **Licence messages (file 27):** the owner reviews them; nothing is sent.
5. **Tanzil data:** added when Phase 1 starts, not before. Text verbatim, attribution shown, checksum stored (the importer already has a checksum gate). Every Bismillah comes from the imported data; the hard-coded one in `learn/lesson.blade.php:25-31` (08 O-16) is removed in Phase 1. The reader stays behind the flag that is off in every release until the board exists.
6. **Verification run (read-only):** backend 192 tests, 191 passed, 1 skipped (PostgreSQL-only CHECK), 0 failed; mobile type check passed and both apps (pro, quran) built for Android and web. Built rows in files 07 and 33 labelled Verified (tests pass) or Code only (not run).

## 12. Owner decisions (2026-12-09, after the provider comparison)
1. **File 34:** the join-flow design (single-use expiring links, lobby, guardian-controlled sessions, no personal data in the link, acceptance tests) is **confirmed in writing**. The provider is **not** confirmed: leading candidate 8x8 JaaS, fallback Whereby, pending written answers.
2. **Phase 1 is unblocked.** Its slice (section 4) contains no video. This replaces the condition in section 9 and the "do not start Phase 1" line in section 10.
3. **New release gate (live sessions):** no live-session feature ships until a video provider is chosen **and** its data-processing agreement has been reviewed by counsel. This applies to every surface (Quran and Arabic, web and mobile) and to any pilot with real learners.
4. **Provider questions** to 8x8 and Whereby are drafted in file 36 for the owner to review. Nothing is sent.
5. **Live sessions today:** unknown whether real children use them. The owner treats it as yes and applies the file 34 s9 checklist themselves.

## 13. Owner decisions (2026-12-09, after the Phase 1 slice)
1. **Brand:** file 37 supplied. Lisan Quran is emerald and Lisan Pro is teal, using the existing values; where web and mobile differ the web follows mobile (done: Pro `#3A5A50`, Quran `#187A56`). Gold is the action colour only (conflict with the current buttons is listed in `docs/brand/brand-token-differences.md`).
2. **New release gate (parent verification):** parent registration is **not enabled for real children in any live environment** until counsel decides the verification method per market. Email-confirmed consent is an interim placeholder. Options and per-market comparison: file 38.
3. **Date of birth:** dropping `student_profiles.date_of_birth` is approved as a separate, later migration. It is prepared but must not be run in any environment until `php artisan lisan:check-age-bands` passes on that environment and a database backup has been taken and checked (see `database/migrations-pending/README.md`).
4. **Tatweel:** the stored Tanzil text stays verbatim. The affected places and a rendering comparison of both variants are prepared for a qualified reviewer (`docs/research/39-tatweel-review/`). No variant is chosen by us.
5. **Tanzil commercial use:** licence wording quoted and a confirmation request drafted (file 40). Nothing sent.
6. **Sessions and tokens:** API tokens for the parent and child apps expire after 30 days. Admin and tutor panel sessions are shorter: 30 minutes idle and 8 hours absolute, and a "remember me" login is not honoured on the panels.
7. **Age bands (proposal for counsel):**

| Band | Edges (age in whole years) | Reasoning |
|---|---|---|
| 3-5 | 3 to 5 | Pre-readers; every session is parent-led. |
| 6-8 | 6 to 8 | Early readers (alphabet and Qaida stage); still parent-supervised. |
| 9-12 | 9 to 12 | Independent readers who are still under 13, the US COPPA threshold and the UK age of digital consent. |
| 13-15 | 13 to 15 | Above COPPA but under 16, the default GDPR age of digital consent (member states use 13 to 16), so parent consent is still assumed. |
| 16-17 | 16 to 17 | Above every GDPR consent age but still minors (under 18 in KSA, the UAE and India). |
| 18+ | 18 and over | Adults. Not offered for child profiles. |

Edges align with the legal thresholds 13, 16 and 18. All bands under 18 are treated as children (leaderboard exclusion, parent consent). Counsel to confirm the edges per market.

### Next steps added
- **Password reset** for parent and learner accounts on web and mobile (email link, signed, expiring; no account enumeration).
- Run `lisan:check-age-bands`, back up, then run the pending date-of-birth drop (only after approval per environment).

## 14. Gaps found in the Phase 1 verification (2026-12-09, owner asked to record them)

A read-only check of branch `phase-1/slice` (commits 40287db to 27c8606) against sections 4, 12 and 13. Result: backend 245 tests, 244 passed, 1 skipped (PostgreSQL-only CHECK), 0 failed; mobile type check passed; Lisan Pro and Lisan Quran build for Android. Tanzil file checksum matches the stored SHA-256; the typed Bismillah is gone; reader and verse-of-the-day flags are off by default; child-age learners are kept off the leaderboard; tokens expire after 30 days; the date-of-birth drop has not been run. The items below are **open** and must be closed or accepted by the owner.

| # | Gap | Plan rule it breaks | Evidence | Proposed close | Status |
|---|---|---|---|---|---|
| G-1 | Live sessions are still active on all four surfaces, with the public `meet.jit.si` as the default, and nothing stops a child-age learner from joining | s12 item 3: no live-session feature ships until a provider is chosen and counsel has reviewed its DPA | `backend/config/lisan.php` (`live.provider` default `jitsi`, `jitsi_domain` default `meet.jit.si`); join endpoints have no age-band or child check (`Api/V1/LiveSessionController::join`, `Web/LearnController::join`) | A `live_sessions` feature flag, off by default, that hides the live tab, list and join on web and mobile and makes the join endpoints return 404; plus a server check that refuses join for any child age band until the file 34 design is built. Until then the owner's file 34 s9 checklist is the only protection | Closed in Wave 1 (2026-12-10) |
| G-2 | No switch to keep parent registration off in a live environment | s13 item 2: parent registration not enabled for real children until counsel decides the verification method | No `parent_registration` setting in `config/lisan.php` or `.env.example`; parent sign-up routes are always on (`routes/web.php`, `routes/api.php`) | A `parent_registration` feature flag, off by default, guarding parent sign-up and child-profile creation on web and API, with a test; turned on only per environment after counsel's decision | Closed in Wave 1 (2026-12-10) |
| G-3 | The mobile reader screen is not behind the mobile reader flag | s4 "reader behind a flag that stays off in every release" | `mobile/src/app/parent/reader/[id].tsx` does not check `quran_reader` (`mobile/src/lib/features.ts`); the API is guarded (`feature:quran_reader`, 404), so the screen shows nothing but can be opened | Guard the route and any link to it with `isOn('quran_reader')`, the same as other flagged screens | Closed in Wave 1 (2026-12-10) |
| G-4 | Redesign v2 (flat surfaces, docked tab bar with raised Speak, gold primary actions) on web and mobile is not recorded as approved | P0-24 and s9: design direction is the approved Dec 7 emerald Home design | Commits `e2a455b` (web), `27c8606` (mobile); no approval found in plan 20 or file 28 | Owner confirms or rejects it; if confirmed, record it here and update file 28 | Waiting for owner |
| G-5 | Lessons have no content: 0 of 66 seeded lessons have a video, the text is seeder placeholder that promises a video and vocabulary that do not exist, and the lesson page supports one optional video link only | Brief 5.4 and 5.8 (interactive lessons); rule "mark demo content as DEMO" (section 15) | `DemoSeeder.php:204-216`; `learn/lesson.blade.php`; file 33 O-015 | Lesson player F-105 (Wave 2) with DEMO-marked content kept out of production builds | Open |

**Update 2026-12-09 (Wave 0):** the redesign is now design v5 "Riwaq" (commits 4c597a2 to ded4416), which replaces v2; G-4 now asks for approval of v5. G-1, G-2 and G-3 were re-checked at 5d3a22e and are still open (no `live_sessions` or `parent_registration` setting; `parent/reader/[id].tsx` does not check `quran_reader`). They are Wave 1 items.

Not verified in this check: the uncommitted work in progress on the branch (included in the test run, still changing); screens on a device or emulator; the Tanzil file byte for byte against the official download.

## 15. Implementation waves (owner instruction, 2026-12-09)

The owner approved the status review as the baseline and asked for the full plan to be built in waves, in order, without skipping a gate. Waves map onto the phases in section 3; they do not replace them.

**Ground rules.** (1) Decisions that belong to the owner, the board or counsel are prepared and listed, never taken. (2) Never without the owner's written approval: send licence messages; contact vendors, schools or authorities; run the date-of-birth removal; merge to main; deploy; turn a flag on in a live environment. (3) No hand-typed Quran or hadith text and no AI-generated religious content; Quran and hadith only from licensed sources with checksum, attribution, licence, grade and version stored; interpretive content is structure only until the board approves it. (4) Demo content is marked DEMO and kept out of production builds. (5) Children: minimum data, no ads, trackers or analytics SDKs in child flows; a child-facing feature with no moderation stays off. (6) Every gate and flag is enforced on the server. (7) **Definition of done:** code, unit, integration and end-to-end tests on both web apps and both mobile apps, both brands, English and Arabic RTL, accessibility checks, default-off flags where relevant, docs updated; otherwise the item stays Partial. (8) Small commits, one per item where possible; full suite before each report.

| Wave | Content | Gate |
|---|---|---|
| 0 Stabilise | Commit email verification; full suite on HEAD and fix design v5 regressions; correct the status report; update files 07, 20, 33 | none |
| 1 Safety and security | Server flags with audit log (F-103) first; live-video kill switch and child join block (G-1); parent sign-up switch (G-2); mobile reader behind its flag (G-3); password reset; MFA for panels (F-100); chat report, block, moderation queue, chat off for children (F-101); SDK and third-party list, trackers removed from child flows (F-090); leaderboard age banding and opt-in (F-081); AI off for children and moderation design (F-093, F-060, F-037); date-of-birth removal prepared, not run | **Stop and report; wait for the owner's go-ahead** |
| 2 Platform not blocked | Lesson player (F-105); board tooling (F-094 scholar role, F-063, F-066, F-039, F-058A, F-099, F-061); F-062; learning engines (F-012, F-040, F-064, F-041, F-096, F-019, F-021); Arabic structure (F-033, F-034, F-035, F-032, F-044, F-045); LMS (F-070, F-073, F-074, F-072, F-075, F-076); engagement (F-080, F-082, F-083, F-086); Urdu (F-043, machine strings marked DRAFT); WCAG 2.2 AA audit (F-095); pricing and scholarship mechanics without prices (F-098) | If design v5 is not approved (G-4): logic and APIs first, small UI changes |
| 3 Quran depth | Source adapters with licence metadata for F-002 to F-009, F-013 to F-015, F-023, all behind off flags; content only where the licence is confirmed; F-005, F-006, F-011 content waits for the board | P0-14, P0-15 licences in writing |
| 4 Speech and AI | F-091 voice data rules first; comparison and flagged prototype for F-036, F-017, F-018, F-020, F-022; F-060, F-037 with citations only; F-093 tests pass before any child use | Production waits for P0-13 approval |
| 5 Blocked items (prepare only) | F-038 provider shortlist and counsel questions; ZATCA phase 2 in sandbox (F-102) with placeholder VAT and CR; payout ledger in test mode; Phase 5 content types and review flow only; finish P0-03, 16, 17, 18, 21; read Sunnah.com, Dorar, KFGQPC terms (P0-04); counsel question packs (P0-07, 08, 09, 10, 14); cost sensitivity (P0-11, 12) | P0-05, P0-19, P0-20 and pilots wait for the owner |

**Wave 0 result (2026-12-09).** Email verification committed (5d3a22e, by the other session). Backend at 5d3a22e: 262 tests, 261 passed, 1 skipped (PostgreSQL-only CHECK), 0 failed; mobile type check passed; Lisan Pro and Lisan Quran export for Android and web. No design v5 regressions found. File 07 recounted: 96 counted rows, 0 done, 37 partial, 59 not started (section J adds 13 rows from the brief). **Finding:** the repo has no end-to-end test tooling for web or mobile, so under the definition of done no item can be Done until it exists; setting it up is the first Wave 1 task.

**Wave 1 result (2026-12-10, commits dd39222 to 522c240; stopped for the owner's go-ahead).** Backend at 522c240: 350 tests, 349 passed, 1 skipped, 0 failed; mobile type check passed, lint 0 errors (6 old warnings); Lisan Pro and Lisan Quran export for Android and web. Items: F-103 server flags; G-1, G-2, G-3 closed (gates off by default, enforced on the server); password reset, devices, staff MFA (F-100); chat report, block, moderation queue, chat off for children (F-101); third-party inventory with Google Fonts removed and the list published (F-090, file 42); leaderboard opt-in, no children, per app (F-081); AI hard rule for children and moderation design (F-093, F-060, F-037, file 43); date-of-birth removal runbook and verification command, not run. File 07: 96 rows, 0 done, 40 partial, 56 not started. **No item is Done:** the repo has no end-to-end test tooling, which needs the owner's approval because it adds dependencies (decision D-1 below).

### Decisions needed after Wave 1

| # | Decision | Owner | Recommended | Needed by |
|---|---|---|---|---|
| D-1 | Add end-to-end test tooling (new dev dependencies): Playwright for both websites and both mobile apps' web builds; Maestro for native Android on the emulator | owner | Approve both | Before Wave 2 starts (no item can be Done without it) |
| D-2 | Make staff MFA required (`LISAN_STAFF_MFA_REQUIRED=true`) | owner | Yes, before any live environment | Before first deployment |
| D-3 | Lesson video embeds (YouTube, Vimeo) on pages child accounts can open | owner | Click-to-load for everyone and self-hosted video only for child accounts (file 42 s2) | Before child accounts open lessons |
| D-4 | Approve design v5 "Riwaq" (G-4) | owner | Decide; Wave 2 builds logic first until then | Start of Wave 2 |
| D-5 | Age-assurance method for learners who sign up themselves (today an unchecked self-declared learner type or band) | counsel | Ask "I am 18 or older" at sign-up as an interim step, counsel to confirm per market | Before public launch |
| D-6 | Remove unused mobile dependencies `@react-native-community/netinfo` and `expo-device` | owner | Remove | Any time |
| D-7 | AI pass marks, log retention and age bands (file 43 s7) | owner, counsel | As proposed in file 43 | Before Wave 4 |
| D-8 | Retention period for chat reports and hidden messages | counsel | 12 months for reports, hidden messages purged after 90 days | Before launch |
| D-9 | Opening `chat_for_minors`, `live_sessions`, `parent_registration` in any live environment | owner (counsel for D-9b) | Keep off; open only with written approval per environment | Ongoing |

G-1, G-2 and G-3 in section 14 are closed by Wave 1. G-4 (design approval, now v5) and G-5 (lesson content) stay open.

**Housekeeping, decisions and test baseline (2026-12-10, commits 087d6ae to f151925).**
- Owner decisions built: D-2 staff MFA required (authenticator app; email only as recovery); D-3 videos load only on click, never YouTube or Vimeo for children; D-5 neutral age question, band only, parent route and 24-hour lock below the cut-off (setting, 18, pending counsel); D-6 expo-device removed (netinfo restored: pusher-js needs it on native; its check now calls our own server); D-7 AI policy values as settings (floor 13); D-8 retention settings and a daily purge job; D-9 live environments need the owner's approval reference and, for child-facing flags, counsel's. D-4 (design v5) not yet confirmed: logic first.
- Housekeeping: one writer per branch agreed with the other sessions; development database backed up (restore checked) and migrated (date-of-birth removal not run); PostgreSQL test run added (phrase CHECK test now runs; found and fixed a webhook transaction bug); 1,630 Arabic strings in docs/i18n/arabic-review.csv. **Push to origin was blocked by the tool's permission check and needs the owner's permission.**
- Test baseline: Playwright on both websites and both apps' web builds, with accessibility (axe, WCAG 2.2 AA) and Arabic right-to-left checks; every Wave 1 item has flows; all pass. Fixes found: app screen-reader roles were missing on web, contrast and accessible-name issues, an account switch that could opt a learner into the leaderboard. Maestro flows for native Android written; **not yet run: drive C: has about 2 GB free and the release build needs more.** CI jobs for both e2e suites added; iOS is a gap until a macOS runner exists.
- Tests at f151925: backend SQLite 374 run, 373 passed, 1 skipped, 0 failed; PostgreSQL 374 run, 374 passed, 0 failed (at 07f83b7, backend unchanged since); Playwright 40 flows across the four web projects passed (at 21f0542; later commits change only native and CI files and the netinfo import); Maestro native Android: not run.
- Re-marking: no Wave 1 item becomes Done yet, because native Android end-to-end has not run. Everything else in the definition of done is met for F-100, F-101, F-081, F-090, F-103 and the gates G-1 to G-3; they become Done when the Maestro run passes (local after freeing disk space, or in CI after the push).

### Wave 2 progress: board tooling and lesson player (2026-12-10, branch wave2/board-and-lessons, 7db9193)

Work is on separate branches (owner, 2026-12-10): this branch holds board tooling and the lesson player; the LMS work of the other session is on `wave2/lms`. Nothing is merged into `phase-1/slice` or main without the owner.

- **Board tooling** (F-094 scholar role, F-063, F-039, F-058A, F-099, F-066, F-061, F-109): scholar accounts verified by an admin; scholar portal with MFA; review workflow for every content type with versioned approvals (two by default), per-school approval for fiqh and worship, depiction block, hadith reference and grade required, source-only areas need an approved licensed source; error reports; scholar questions for adults only; append-only audit log. Flags `religious_content` and `scholar_questions` exist, default off. **No religious content was written or imported**: the tools are empty until the board approves sources and content (ground rule 3).
- **Lesson player** (F-105), one build for both apps: video under the D-3 rules, chapters, caption tracks in English and Arabic (WebVTT, DRAFT until a person checks them), transcript made from the captions, vocabulary, lesson materials, exercises (quiz, phrase practice), reviewer and date (F-039 for lessons, cleared on edit), resume position. Admin editors for chapters, captions and vocabulary. DEMO lessons are labelled and refused in production. Demo chapters, captions and vocabulary for Lisan Pro come from the narrated demo videos; Lisan Quran lessons get the structure only.
- Tests at 7db9193: backend SQLite 416 run, 415 passed, 1 skipped; PostgreSQL 416 run, 416 passed; Playwright 82 flows across the four web projects (both websites, both app web builds): 81 passed in the full run, the one failure (staff sign-in timing on a slow test server) passed on re-run and its wait was lengthened; Maestro native Android flows written (f061, f066, f105), not yet run; iOS gap.
- Status: 0 done, 46 partial, 50 not started (F-058A, F-061, F-063, F-066, F-099, F-109 moved to Partial). Nothing becomes Done before the native Android run.
- **Expert registry** (F-062, 165accf to 1a740a1): credentials checked one by one (where the document is kept, never a copy), expiry dates and a daily lapse job, verification only with a valid checked credential, only verified teachers given groups or content review, school as a specialisation, adult star ratings (average from 3), 'Verified teacher' on all four surfaces. Tests at 1a740a1: backend SQLite 426 run, 425 passed, 1 skipped; PostgreSQL 426/426; Playwright F-062 flows 10/10 on the four web projects; native flow f062 written, not run.
- **Accessibility audit** (F-095): automated WCAG 2.2 A and AA checks (axe) on the public and learner pages of both websites and on the main learner screens of both app web builds, in English and Arabic (right to left); no serious or critical finding remains. Fixed: a skip link and a focusable main region on every web page, reduced motion on the websites, and spoken names that match the visible text on app course cards, module sections and the lesson transcript button (WCAG 2.5.3). An accessibility statement is public at `/accessibility` and linked from the footer; it lists what is not yet checked. Not done: testing with TalkBack and VoiceOver by people, the iPhone app, and larger text above 110% in the apps (D-16). Tests: backend SQLite 429 run, 428 passed, 1 skipped (AccessibilityStatementTest 3 new); full Playwright run, 102 flows on the four web projects: 97 passed; of the 5 failures, 2 were the transcript button finding (fixed, then passed) and 3 were long multi-person flows that ran past 60 seconds on a slow machine (their limit raised to 120 seconds, then passed). Native flows not run (iOS gap; Android waits for disk space).
- **Urdu** (F-043): Urdu exists on both websites and in both apps but is offered only while the new `urdu` flag is on (off by default; the server refuses Urdu as a saved language while it is off, and an app using Urdu goes back to English when the flag goes off). Right to left. 188 machine-drafted strings for the core screens (navigation, sign-in and sign-up, dashboard, profile and account), every one marked DRAFT in `docs/i18n/urdu-review.csv` for a reviewer; everything else falls back to English. The websites show a DRAFT notice while in Urdu; the app pickers label it DRAFT. Emails and invoices stay in English for Urdu users. Also fixed: choosing a language on the website from an address that carried `?lang=` sent the visitor back to the old language. Tests: backend SQLite 436 run, 435 passed, 1 skipped (UrduLocaleTest 7 new); full Playwright web run on both sites 66 flows, 65 passed, the one failure a multi-person flow over 60 seconds (limit raised to 120, then passed); Urdu app flows 4/4 on both app builds; native flow f043 written, not run.
- **Pricing structure and scholarships** (F-098, no prices set): a course with nothing to pay (free, or a full scholarship) enrols at once without the payment gateway. Scholarships on both websites and both apps behind the `scholarships` flag (off by default): an adult asks for help with one course (a short optional reason, no documents), an administrator awards a percentage or declines in the admin screen, every step is in the audit log, and the award comes off the price before VAT on the learner's next order and shows at checkout. Children cannot apply. Plan tiers (individual, family, school) exist in the admin screen with no price and switched off; a plan cannot go on sale without a price. Selling plans is not built. Tests: backend SQLite 445 run, 444 passed, 1 skipped (ScholarshipTest 9 new); full Playwright run, 120 flows on the four web projects: 118 passed, the 2 failures were a test fault (the same reason text matched rows from an earlier run; made unique, then 6/6 on both sites); native flow f098 written, not run.

### Decisions needed (Wave 2)

| # | Decision | Owner | Recommended | Needed by |
|---|---|---|---|---|
| D-10 | New mobile dependencies `expo-video` and `react-native-webview` (an in-app lesson video player, `LessonVideo.tsx` and `EmbedPlayer`) appeared uncommitted in the main working folder; neither this session nor the LMS session wrote them | owner | Find who added them; if kept, approve both (in-app playback lets chapters seek and the position save from the app) | Before the lesson player is merged |
| D-11 | Arabic caption tracks for lessons: who translates and checks them (no machine translation is shown as final) | owner, board for Quran-track lessons | A qualified Arabic reviewer per lesson; machine drafts stay marked DRAFT | Before real lesson content |
| D-12 | Merge order of `wave2/board-and-lessons` and `wave2/lms` into `phase-1/slice` | owner | Board and lessons first, then LMS (the lesson screen changes on both) | End of Wave 2 |
| D-13 | Two versions of F-062 (teacher credentials) were built, one on each branch | owner | **Decided 2026-12-10: keep the `wave2/board-and-lessons` version and add credential expiry (done, 1a740a1).** The `wave2/lms` version (`TutorCredential`, `CredentialService`, its `tutor_credentials` migration and credential screens) must be dropped or reworked onto this one before that branch merges; its payouts stay on `wave2/lms` | Before `wave2/lms` merges |
| D-14 | The uncommitted `wave2/lms` work also covers the Arabic structure group (F-033 alphabet, F-034 placement, F-035 CEFR levels, F-044 and F-045 reading aids) | owner | Leave that group to `wave2/lms`; this branch does not build it (avoids a third duplicate) | Now |
| D-15 | Wording of the public accessibility statement (`/accessibility`): it states the WCAG 2.2 AA target, how we check, what is not yet checked and a support contact; it makes no promise of a response time | owner, counsel | Approve as written, or give the wording and any response-time promise to add | Before launch |
| D-16 | The apps cap the phone's larger-text setting at 110% (a design choice to keep layouts intact); WCAG 1.4.4 expects text to scale to 200% | owner, design | Raise the cap to 200% after a layout check of every app screen at that size; until then the statement names the gap | Before launch |
| D-17 | Urdu typeface: Nastaliq (the usual style for Urdu readers) or the Naskh-style Arabic font the apps already use. Today Urdu uses the device's and site's Arabic-script font. A Nastaliq font is a new asset with its own licence and needs taller line heights | owner, design | Nastaliq for Urdu, after checking its licence and the line heights on the main screens | Before the urdu flag is turned on |
| D-18 | Who reviews the Urdu strings, and which screens must be reviewed before the urdu flag is turned on anywhere live (today 188 core strings are machine drafts; the rest shows in English) | owner | A paid native Urdu reviewer checks `docs/i18n/urdu-review.csv`; the flag stays off until the core screens are reviewed | Before the urdu flag is turned on |
| D-19 | Does an order with nothing to pay (a free course, or a 100% scholarship) need a ZATCA tax invoice? Today none is issued for it; paid orders with a scholarship get an invoice on the discounted amount | accountant, counsel | Ask the accountant; if one is needed, issue a zero-value invoice | Before a free course or a full scholarship is offered live |
| D-20 | Prices and scholarship rules: the price of each course and of the individual, family and school plans; who qualifies for a scholarship, how much, how many per year and who decides; whether the reason a learner gives may be kept and for how long | owner; counsel for the data kept | Owner sets prices and criteria; counsel confirms the scholarship data notice; the scholarships flag stays off until then | Before the scholarships flag or any plan is switched on |
| D-21 | Work built twice on two branches. wave2/lms (other sessions) also has F-043 Urdu, F-095 accessibility, F-105 lesson player, F-062 teacher registry and F-096 offline packs (79adf98, 78cd8a4). F-096 was therefore not built again on wave2/board-and-lessons. The biggest difference: Urdu on wave2/lms is on for all four surfaces with machine-translated text, while here it is behind the urdu flag (off) with a DRAFT banner until a native reviewer signs off (D-18). Which version of each item goes to main? | owner | Keep this branch's Urdu (flag off, DRAFT) and F-062 (with credential expiry, D-13); compare F-095 and F-105 side by side; take F-096 from wave2/lms | Before either branch is merged |

## Change log
- 2026-12-09: P0-02 and P0-06 moved to done as draft after file 33 (own-apps inventory). File 33 adds slice inputs: remove the typed Bismillah, load the Tanzil file, guardian link and age signal, leaderboard default off for children, token expiry and password reset (see 08 O-16 to O-21).
- 2026-12-09: backlog approved with the live-video condition; section 11 records the owner decisions after file 33; P0-19 criteria drafted (file 35).
- 2026-12-09: section 12 added: file 34 join-flow design confirmed, Phase 1 unblocked, live-session release gate (provider chosen and DPA reviewed by counsel) recorded; provider questions drafted (file 36).
- 2026-12-09: section 13 added: brand accents follow mobile, parent-verification release gate (file 38), date-of-birth drop prepared not run, tatweel review pack, Tanzil confirmation draft, staff session limits, age-band proposal, password reset added to next steps.
- 2026-12-09: section 14 added: gaps G-1 to G-4 from the read-only Phase 1 verification (live-session gate, parent-registration switch, mobile reader flag, redesign v2 approval).
- 2026-12-09 (Wave 0): lesson player added to Phase 2; G-5 added; G-4 now refers to design v5; section 15 records the owner's waves, ground rules, definition of done and the Wave 0 result.
- 2026-12-10 (Wave 1): result, decisions D-1 to D-9, G-1 to G-3 closed.
- 2026-12-10: decisions D-2 to D-9 built, housekeeping, test baseline result recorded (native Android run pending disk space or push).
- 2026-12-10 (Wave 2): board tooling and lesson player progress at 7db9193; decisions D-10 to D-12 added.
- 2026-12-10 (Wave 2): F-062 built; decisions D-13 (owner chose this F-062 with expiry) and D-14 (Arabic structure left to wave2/lms) recorded.
- 2026-12-10 (Wave 2): F-095 accessibility audit and statement; decisions D-15 (statement wording) and D-16 (app text size cap) added.
- 2026-12-10 (Wave 2): F-043 Urdu behind a flag with DRAFT strings; decisions D-17 (Urdu typeface) and D-18 (Urdu review) added.
- 2026-12-10 (Wave 2): F-098 free orders, scholarships behind a flag and plan tiers without prices; decisions D-19 (invoice for zero-value orders) and D-20 (prices and scholarship rules) added.
- 2026-12-12 (Wave 2): F-096 found already built on wave2/lms (79adf98), not built again; D-21 (work built on both branches) added; testing walkthrough for this branch added.
