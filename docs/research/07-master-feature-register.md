# 07 - Master Feature Register (draft v1, 2026-12-09)

**Structure reminder:** the product is **2 apps, 4 surfaces**: Quran and Islamic learning (**QM** mobile, **QW** web) and Arabic learning (**AM** mobile, **AW** web). They share one layer (identity, schools/boards, teachers/parents, human and AI experts, gamification, assessment). "Shared" below means built once and surfaced in all four.

**How to read the competitor columns.** They come only from the verified matrices in [02a](02a-quran-app-competitor-analysis.md) section 2 (Quran refs: Ad = Adnan, Ta = Tarteel, Gr = Al Quran/Greentech, Qy = Quranly, LQ = Learn Quran Tajwid) and [02b](02b-arabic-app-competitor-analysis.md) section 4 (Arabic refs: Ab = Arabius, Du = Duolingo, Mo = Mondly, Ka = Kaleela, Pi = Pimsleur, Ya = Yallah Speak, Th = Tahki, Lj = Lahja by Zayd). Statuses: **FS** Fully Supported, **PS** Partially Supported, **NS** Not Supported (no evidence in what we read, NOT proof of absence), **NV** Not Verified. None of the apps was run; judgments come from store listings, vendor text and trackers. Where a feature was never looked for in those apps, the cell says "not in reviewed lists" (= Not Verified).

**Our build column (rebuilt 2026-12-09 from [33-our-apps-feature-inventory.md](33-our-apps-feature-inventory.md), P0-02/P0-06):** Built / Partial / Shell / Seed-demo / Not found, with the file 33 row id (O-nnn). "Built" means a code path exists and a test or seed covers it; the tests were read, not run. The repo, not the competitors, is the source for this column. **Surface caveat from file 33 s1:** today there is ONE web site with two track pages (AW and QW are not separate apps), and the two mobile builds (AM, QM) differ only by name, bundle id, icon colour, a hidden track picker and one Home tile. A cell marked Built therefore applies to all four surfaces unless it says otherwise. **Verification (2026-12-09):** every Built cell is labelled Verified (tests pass) or Code only (not run), from the backend test run in file 33 (192 tests, 191 passed, 1 skipped, 0 failed). Partial cells are not labelled; their built parts carry the label in the file 33 row they cite.

**Update 2026-12-09 (Wave 0, commit 5d3a22e):** cells changed by the Phase 1 slice and design v5 were rewritten from the code (F-001, F-012, F-071, F-081, F-092, F-094, F-097, F-100, F-104); backend 262 tests, 261 passed, 1 skipped, 0 failed; both mobile apps build for Android and web. **Definition of done (owner, 2026-12-09):** a row becomes Done only with code, unit, integration and end-to-end tests on both web apps and both mobile apps, both brands, English and Arabic RTL, accessibility checks, default-off flags where relevant, and docs updated. No row meets it yet: there is no end-to-end test tooling in the repo. Status counts are in the summary at the end.

**Numbering:** each section has its own block of numbers (A 001-012, B 013-023, C 030-045, D 050-059, E 060-066, F 070-076, G 080-086, H 090-099, I 100-104, J 105-117). The unused numbers F-024 to F-029, F-046 to F-049, F-067 to F-069, F-077 to F-079 and F-087 to F-089 were never assigned in any version of this file (checked in git history): nothing was retired or lost. Features from the brief that had no row are added in section J.

**Priorities:** P0 essential, P1 high-value, P2 advanced, P3 future. **Evidence** points to the research file/section. "Gate" marks a mandatory release gate (child safety, authenticity, privacy).

---

## A. Quran text, reading and understanding (App 1)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-001 | Authenticated Quran text with visible source | FS: Ad, Ta, Gr, Qy. PS: LQ (examples only). Source named by none of the five | NS | 4 of 5 do not disclose text source (W10); Adnan's King Fahd claim is vendor-only | Named source (KFGQPC or Tanzil), version number, in-app attribution, error-report channel | QM QW | All | P0 Gate | 02a s4, W10; 06 (Tanzil CC BY 3.0 verified; KFGQPC licence page unverified) | Partial: Tanzil Uthmani file in the repo with its SHA-256 checked on import (O-037); reader API behind `feature:quran_reader`, off in every release, server returns 404 (QuranReaderTest); the typed Bismillah is removed (NoTypedReligiousTextTest); no reader is visible in any release · **Verified (tests pass) at 5d3a22e** |
| F-002 | Script and riwaya choice | FS: Ta (2 scripts), Gr (5). N: Ad. NV: Qy, LQ. Riwaya stated by none | NS | No app states riwaya or qira'a (W12) | Hafs in Madani and Indo-Pak at launch; other riwayat only after named-scholar review | QM QW | Teens, adults | P1 | 02a rows 2, 41 | Not found |
| F-003 | Mushaf page view | FS: Ta, Gr. NV: Ad, Qy. NS: LQ | NS | none noted | Mushaf-first page reader for adults | QM QW | Teens, adults | P0 | 02a row 3 | Not found |
| F-004 | Colour-coded tajweed text | FS: Gr. PS: Qy, LQ. NS: Ad. NV: Ta | NS | none noted | Tajweed colour layer, toggleable, legend linked to tajweed course | QM QW | All | P1 | 02a row 4 | Not found |
| F-005 | Translations | FS: Ta, Gr (170+), Qy. NS: Ad, LQ | NS | Translation source per edition not shown; Quranly Dutch errors (W18) | Named translator per edition, original Arabic always visible and visually distinct from translation | QM QW | All | P0 Gate | 02a rows 5, W18; 06 (per-edition licences unverified) | Not found |
| F-006 | Tafsir with named author and short/detailed levels | FS: Gr only. PS: Qy. NS: Ad, Ta, LQ | NS | No madhhab or difference-of-opinion handling stated (W12) | Named tafsirs (e.g. Ibn Kathir, Tabari), authorship cited, differences of scholarly opinion labelled | QM QW | Teens, adults | P0 Gate | 02a row 6, s4 | Not found |
| F-007 | Word-by-word meaning, roots, grammar | FS: Gr. PS: Qy. NS: Ad, Ta (roots), LQ | NS | Depth only at Greentech | Tap-through word meaning and roots, linked into the Arabic app vocabulary | QM QW | Teens, adults | P1 | 02a rows 7-8 | Not found |
| F-008 | Multiple reciters and audio | FS: Ta, Gr (80+). PS: Ad (several since 2024), Qy. NS: LQ | NS | none noted | Multiple named reciters, licence per reciter confirmed | QM QW | All | P0 | 02a row 9; 06 (Quran Foundation bars redistributing audio) | Not found |
| F-009 | Verse/range repeat and loop | FS: Ad (1-20), Gr. PS: Qy. NV: Ta. NS: LQ | NS | none noted | Repeat 1-20 times with range select | QM QW | Kids, teens, adults | P0 | 02a row 10 | Not found |
| F-010 | Kid reader (large buttons, one ayah per screen, illustrated) | PS: Ad (child UI, 114 backgrounds). One-ayah-per-screen for Qy: not in reviewed lists | NS | Adnan: ads status unverified, 358 MB iOS, last iOS update Aug 2024 (W14) | Kid reader with on-demand content packs and no third-party ad SDKs | QM QW | Kids | P0 | 02a 1.1, W4, W14 | Shell (O-048: kids.tsx behind kids_mode flag, no content) |
| F-011 | Simple kid-level explanations of ayahs | Not in reviewed lists | NS | Scholar-reviewed simplification is a content risk | Age-banded explanations authored with AI, reviewed by a named scholar before publishing | QM QW | Kids | P1 | spec A3; 10 governance | Not found |
| F-012 | Bookmarks, notes, last-read | FS: Gr. PS: Qy, LQ. NV: Ad, Ta | NS | Last-read and search crashes at Greentech (W9) | Reliable last-read, tested sync and search | QM QW | Teens, adults | P0 | 02a row 28, W9 | Partial: last-read saved per child through the reader API and recorded as a progress event (QuranReaderTest), behind the off reader flag; no bookmarks or notes · **Verified (tests pass) at 5d3a22e** |

## B. Tajweed, recitation and hifz (App 1)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-013 | Qaida / alphabet with letter forms and sounds | FS: LQ. PS: Ad (alphabet nasheed). NS: Ta, Gr, Qy | NS | none noted | Qaida pathway for kids and new learners, linked to Arabic alphabet in App 2 | QM QW | Kids, new Muslims | P0 | 02a row 19 | Not found |
| F-014 | Tajweed rules course (theory, practice, test) | FS: LQ. NS: Ad, Ta, Gr, Qy | NS | "Sanad scholars" claim names no one (W11); quiz results paywalled (W3) | Course with named reviewers, review log per lesson, results never paywalled | QM QW | All | P0 Gate | 02a rows 18, 21, W3, W11 | Not found |
| F-015 | Makharij pictures and video | FS: LQ only | NS | Crashes/video freeze reported (W19) | Makharij media in offline lesson packs | QM QW | All | P1 | 02a row 20, W19 | Not found |
| F-016 | Record and compare with reciter, send to teacher | FS: LQ. PS: Ta (recordings stored). NS: Ad, Gr, Qy | NS | No teacher inbox beyond LQ | Record, compare, submit to assigned teacher with feedback | QM QW | All | P0 | 02a row 17 | Shell (voice_scoring flag off; no teacher inbox) |
| F-017 | Live recitation mistake detection (wrong/skipped/extra words) | FS: Ta (Premium). NS: others | NS | Internet-only, false/missed flags (W6, W7); naive diffing over-flags, 46% of differences benign in one study | Hybrid on-device engine with offline fallback, confidence states, user dispute | QM QW | Teens, adults | P0 | 02a rows 13, W6, W7 | Shell (voice_scoring flag off); QuranMatcher string-to-ayah matching with diffs is a Partial base |
| F-018 | Automatic tajweed scoring | NS in all five (Ta checks words only) | NS | Open gap (W1); accuracy for children untested | Research track with human-labelled test set; shown as guidance, never a ruling; do not market until validated | QM | All | P2 | 02a row 16, W1 | Shell (voice_scoring flag off) |
| F-019 | Hidden-verse recall and random-start test mode | FS: Ta. NS: others | NS | none noted | Hifz test modes for adults; kid version with stars | QM QW | Kids, teens, adults | P1 | 02a rows 14-15 | Not found |
| F-020 | Child-voice / peer repeat-after | FS: Ad. NS: others | NS | Adnan reviewers asked to disable the child voice (single reviews) | Optional peer voice, toggleable | QM | Kids | P2 | 02a row 11 | Not found |
| F-021 | Memorisation tracker with per-surah strength | PS: Ad (per-surah progress). FS: Ta, Qy analytics | NS | none noted | Per-surah and per-ayah strength with revision queue | QM QW | All | P0 | 02a rows 6, 27 | Not found |
| F-022 | Voice search of a verse | FS: Ta. NS: others | NS | none noted | Voice verse lookup | QM | Teens, adults | P2 | 02a row 12 | Not found |
| F-023 | Duas and adhkar | FS: Ad (12+). NS: others | NS | Content only at Adnan | Adhkar library with source citation per item | QM QW | All | P0 | 02a row 30 | Not found |

## C. Arabic language learning (App 2)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-030 | Saudi/Gulf dialect course | NS | FS: Ab, Ka, Th, Lj. PS: Ya (Khaleeji). NS: Du, Mo, Pi | Thin coverage, unreviewed (02b W1); Arabius English-only UI | Saudi/Gulf first, with named native reviewers per accent | AM AW | Adults, expats, embassies | P0 | 02b matrix 3, W1 | Partial (dialects table, demo phrase content) |
| F-031 | Other dialects (Levantine, Egyptian, Maghrebi) | NS | Levantine FS: Ka, Pi, Ya, Th, Lj. Egyptian FS: Ka, Pi, Ya, Th, Lj. Maghrebi FS: Ya, Lj | Quality per accent unverified | Add accents in phases, each with its own reviewer and test set | AM AW | Adults | P1 | 02b rows 4-6 | Partial (dialects and phrase_variants, demo content) |
| F-032 | MSA track (optional) | NS | FS: Du, Ka, Pi, Ya, Th. NV: Mo | Duo/Mondly MSA-only, learners cannot converse (W2) | Speak-first; MSA as an optional layer | AM AW | All | P1 | 02b row 7, W2 | Not found |
| F-033 | Alphabet / script on-ramp | PS (QM Qaida overlaps) | FS: Du, Ka, Ya, Th. PS: Pi, Lj, Ab (script beside audio). NV: Mo | Beginners lost without translation or assumed script (W4) | Skippable script on-ramp plus transliteration toggle | AM AW | Beginners, kids | P0 | 02b row 8, W4 | Not found |
| F-034 | Placement test and levels | NS | FS: Ka, Th. PS: Du. NV: others | none noted | Placement test, accent chosen at onboarding | AM AW | All | P0 | 02b row 9 | Not found |
| F-035 | CEFR-mapped published syllabus | NS | FS: Ka. PS: Mo. NS: Ab, Du, Pi | Depth limited (Duo about A1/A2) (W12) | Published syllabus per accent mapped to CEFR | AM AW | All, institutions | P0 | 02b row 10, W12 | Not found |
| F-036 | Speech recognition and pronunciation feedback per accent | NS | FS: Pi, Ya, Th, Lj (partial). PS: Mo (gated, finicky) | Unproven per accent; Azure Arabic pronunciation assessment unverified; child speech data scarce (about 288 children in one dataset) | Per-accent routing with confidence display; validated on our own recorded test set before launch; avoid automated scoring for young children until validated | AM AW | Teens, adults | P0 Gate | 02b s5-6, W3 | Shell (voice_scoring flag off; no speech service) |
| F-037 | AI voice conversation / roleplay | NS | FS: Ya. PS: Pi (transcripts). NS: Du, Ka, Ab, Th, Lj. NV: Mo | Solo developer, bug complaints, learner audio collected (Ya) | Source-grounded, child-safe AI conversation, accent-aware | AM AW | Teens, adults | P1 | 02b rows 13-14 | Shell (ai-tutor.tsx, no AI backend) |
| F-038 | Live human sessions inside the product | NS | FS: Ab (paid, on site). NS: others | Unclear pricing (02b W9) | Optional human sessions with published price | AM AW | All | P1 | 02b row 15, W9 | Built, high-risk default · **Verified (tests pass)** (O-063, O-064): weekly sessions, join window and attendance; rooms on public meet.jit.si with no lobby, password or token (08 O-1) |
| F-039 | Native-speaker audio and named content reviewers | NS | Audio FS: Ab, Ka, Pi. PS: Mo, Th, Lj. Named reviewers: NS in all eight | No competitor states a reviewer process | Per-item "reviewed by, date" metadata for accent content | AM AW | All | P0 Gate | 02b rows 16-17 | Partial (O-029, O-033): phrases can only be published with a reviewer and date (database CHECK); only one draft demo phrase exists |
| F-040 | Spaced repetition | NS | FS: Ab, Du, Mo, Th. PS: Pi. NV: Ka, Ya, Lj | none noted | Shared review engine across both apps | AM AW | All | P0 | 02b row 18 | Not found |
| F-041 | Hands-free / audio-first mode | NS | FS: Mo, Pi. PS: Th. NS: others | none noted | Audio-first lessons, also serves visually impaired users | AM AW | Adults | P1 | 02b row 21 | Not found |
| F-042 | Offline use | See F-052 | FS: Pi, Th. NV: others | Mostly unknown | Downloadable accent packs | AM | All | P1 | 02b row 22 | Merged into F-096 (2026-12-09); not counted |
| F-043 | UI localisation | Quran apps: Ta 12, LQ 9, Ad 2, Qy 1 | Du 33, Mo 31 (notes), Ka 10 (course languages, per the store text, not UI languages), Ya 8-9, Th 4, Pi 3, Ab/Lj EN | English-only UI (02b W5); thin in kid/habit Quran apps (W13) | Arabic, English, Urdu, Hindi, Indonesian, French, Turkish at launch; full RTL/LTR | All 4 | All | P0 | 02a s3, 02b rows 23, W5 | Partial (O-083: English and Arabic with RTL; Urdu registered but disabled) |
| F-044 | Transliteration / Arabizi aid | NS | FS: Mo, Ka (notes), Lj. PS: Du | Unverified in places | Toggle, never the only representation | AM AW | Beginners | P1 | 02b row 24 | Not found |
| F-045 | Tashkeel (vowel) assistance | PS (F-001) | PS: Th (harakat lessons), Du (vowel tool per blog), Ka | No LLM tashkeel benchmark; Shakkala MIT, CATT checkpoint licence unconfirmed | Machine-vowelled text approved by a human reviewer before teaching use | AM AW QM QW | All | P1 | 02b s6; 06 | Not found |

## D. Islamic knowledge content (App 1: new content areas requested)

No reference app was found with these features. "Not in reviewed lists" means we did not find them in the verified feature lists, not that no app anywhere offers them.

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-050 | Quranic stories (interactive) | Not in reviewed lists | NS | Prophet depiction rules unresolved; no consensus found (04, 13) | Illustrated, narrated stories with no depiction of Prophets by default; scholar-reviewed guideline set | QM QW | Kids, teens | P0 Gate | 04 (depiction section: partially verified) | Not found |
| F-051 | Hadith learning through stories | Not in reviewed lists | NS | Grading and source needed per hadith; Sunnah.com and Dorar commercial terms unverified | Each story linked to a graded hadith with source and grade shown | QM QW | Kids, teens, adults | P0 Gate | 06 (Sunnah.com: no licence found; Dorar: terms not seen) | Not found |
| F-052 | Seerah of the Prophet | Not in reviewed lists | NS | Seerah source licences Unverified | Chronological seerah with source per event | QM QW | All | P0 | 06 (third-pass: Unverified) | Not found |
| F-053 | Life of the Khulafa-e-Rashideen and Islamic history | Not in reviewed lists | NS | Sources Unverified; contested-history handling needed | Sourced narratives with differences of narration labelled | QM QW | Teens, adults | P1 | 06 | Not found |
| F-054 | Stories of the Prophets | Not in reviewed lists | NS | Same depiction issue as F-050 | As F-050 | QM QW | Kids, teens | P0 Gate | 04 | Not found |
| F-055 | Comparative religion | Not in reviewed lists | NS | Sensitive; needs neutral, reviewable sources | Respectful, source-cited modules reviewed by scholars of each tradition where feasible | QM QW | Teens, adults, non-Muslims | P1 | 06 (Unverified) | Not found |
| F-056 | Social responsibilities and character (akhlaq) | Not in reviewed lists | NS | none | Scenario-based lessons with source per teaching | QM QW | All | P0 | spec | Not found |
| F-057 | Worship education: salah, fasting, zakat, hajj, umrah | Not in reviewed lists | NS | Fiqh differences between schools | Step-by-step with the four Sunni schools (Hanafi, Shafi'i, Maliki, Hanbali) shown side by side and "scholars differ" panels; no single view presented as universal (owner policy, see F-058A) | QM QW | All | P0 Gate | 04; 05 gap table | Not found |
| F-058 | Fiqh content by supported madhhab | NS (no madhhab stated by any of the five) | NS | No accredited per-madhhab LLM found (05) | Human-authored, scholar-approved fiqh shown side by side per school; per-madhhab filtering is an optional view only, never the default; AI only retrieves and cites | QM QW | Teens, adults | P1 Gate | 05, W12 | Not found |
| F-058A | Madhhab policy gate (owner policy, plan file 20 decision 4) | NS | NS | No competitor states a madhhab policy | Display Hanafi, Shafi'i, Maliki and Hanbali side by side; Ja'fari content BLOCKED until Ja'fari scholars sit on the scholarly board; never present one view as universal | QM QW | All | P0 Gate | 04 s5; plan/20 | Not found |
| F-059 | Pathway for new Muslims and non-Muslims | Not in reviewed lists | NS | Tone and authenticity risk | Guided pathway with or without a human teacher | QM QW | New Muslims, non-Muslims | P1 | spec | Not found |

## E. AI, human experts and content pipeline (shared)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-060 | Source-grounded Islamic AI teacher | NS | NS (AI only at Ya, Pi coach NV) | No accredited Islamic LLM found for any madhhab (05); LLMs fabricate or favour fluency over citation; Egypt's Dar al-Ifta ruled AI tools impermissible for Quran interpretation (Jan 2026, as reported) | Retrieval-first design: quotes rendered verbatim from the database, citations verified in code, abstain when retrieval is weak, scholar oversight, AI labelled as AI. This is a design recommendation, not a published result | All 4 | All | P0 Gate | 05 | Shell (ai-tutor.tsx, no AI backend) |
| F-061 | Escalation from AI to verified human scholar | NS | NS | Fatwa-type questions must not be answered by AI | Sensitive-topic classifier routes to a registered scholar queue | All 4 | All | P0 Gate | 04 | Not found |
| F-062 | Human expert registry (teachers, scholars) with admin authorisation | NS | Ab (guides only) | None verifiable elsewhere | Credential check, specialisation by subject/language/madhhab, admin approval, ratings | Shared | All | P0 Gate | spec; 04 | Partial (O-049: tutor_profiles and an is_content_reviewer flag; no credential verification or approval flow) |
| F-063 | AI-generated courses reviewed by humans before publishing | NS | NS | No reviewer process stated by any competitor | CMS workflow: AI draft, named reviewer approval, version and audit trail, withdraw/correct | Shared | Institutions, all | P0 Gate | 04 | Not found |
| F-064 | Adaptive learning plans and weakness detection | PS: Ta, Qy analytics | PS: spaced repetition only | none noted | Personal plan from performance, flexible time | All 4 | All | P1 | spec | Partial (O-019: learning path with read-side sequential unlock; no weakness analysis) |
| F-065 | Voice-first navigation | NS | PS: Mo, Pi (audio-first) | none | Voice commands across kid and adult modes | All 4 | All, visually impaired | P1 | spec | Shell (voice_commands flag off) |
| F-066 | Report-incorrect-content and correction workflow | NS | NS | none | In-app report, scholar triage, public change log | Shared | All | P0 Gate | 04 | Not found |

## F. LMS, institutions and tracking (shared)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-070 | Teacher / class tools (classes, assignments, grading) | NS (LQ PS: suggested only) | NS | No school tooling verified in any of 13 apps (W15, 02b W8) | Class codes, assignments, quizzes, auto and manual grading, attendance | Shared (web-first) | Teachers, schools | P0 | 02a row 33; 02b row 27 | Partial (O-061: /teach read-only cohort roster; no assignments or grading, O-024) |
| F-071 | Parent dashboard and consent controls | PS: Ad (parent panel) | NS | Only Adnan has any (W5 related) | Per-child progress, time, quiz and exam results, consent management | Shared | Parents | P0 Gate | 02a rows 31-32 | Partial: web parent portal with per-child progress, consent give and withdraw, email confirmation required before consent (ParentPortalTest, ParentConsentTest); no learning time, quiz or exam results; verification method waits for counsel (plan 20 s13 item 2) · **Verified (tests pass) at 5d3a22e** |
| F-072 | Institution portal and board/curriculum mapping per country | NS | PS: Ab (Corporate Solutions, no detail) | No public approval or SSO route in KSA, GCC or Pakistan found (11) | Configurable per-country curriculum maps and tenant admin | Shared (web) | Schools, boards, embassies | P0 | 11 | Not found |
| F-073 | Quizzes, exams, grading, transcripts | PS: LQ (quiz, paywalled results) | NS | W3 | Item bank, timed exams, transcripts; results never paywalled | Shared | All | P0 | 02a row 21 | Partial (O-020: multiple-choice quizzes, 2 demo quizzes; no exams or transcripts) |
| F-074 | Certificates (digital, institutional) | NS | FS: Ab, Pi. NS: others | Not claimable as "ijazah" or "accredited" from software (04) | Completion certificates, Open Badges 3.0 style; never issue ijazah | Shared | All | P1 | 04, 11 | Not found (O-023: table and model only; no issuing code, no PDF, no route) |
| F-075 | Interoperability (LTI 1.3, OneRoster, QTI, xAPI, SCORM; Google Classroom) | NS | NS | Noor/Madrasati SSO: nothing public found | Standards-based integration layer | Shared (web) | Schools | P1 | 11 | Not found |
| F-076 | Gender-specific learning groups (optional) | NS | NS | none | Optional groups for classes | Shared | Adults, schools | P2 | spec | Not found |

## G. Gamification and social learning (shared)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-080 | Streaks, XP, badges, levels | FS: Ta, Gr, Qy streaks. FS: Ad stars | FS: Du, Ka, Pi, Ya, Th, Lj | Streak fragility (W8); "compulsion" complaints | Gentle streaks with grace days, hideable, server-side, no loss-aversion hearts for children | All 4 | All | P0 | 02a W8; 02b W11; 12 | Partial (O-052 to O-055: points, levels, streaks with grace days built; no badges, O-059) |
| F-081 | Leaderboards | FS: Ad (Game Center), Qy (weekly). NS: others | FS: Du. PS: Ab, Mo, Th. FS: Lj | Public child rankings are a safety and motivation risk (12: Hanus and Fox 2015, about 71 university students, found leaderboards and badges lowered motivation) | Age-banded, aggregate class or school rankings; opt-in; no public child identity | All 4 | All | P1 Gate | 12 | Partial: learners in a child age band never appear (DayOneSafetyTest); adults are still listed by default (opt-out); no age-banded or class leaderboards · **Verified (tests pass) at 5d3a22e** |
| F-082 | Friends and family challenges | FS: Qy (friends). NS: others | FS: Lj (friends/racing) | Roblox state attorney-general suits (allegations, denied) show the risk of open social features | Adult-controlled private groups; cousin/classmate invite via parent or teacher approval only | All 4 | Kids, teens | P1 Gate | 12 | Not found |
| F-083 | School-vs-school and class competitions | NS | NS | none | Aggregate-score competitions run by teachers | Shared | Schools | P1 | 12 | Not found |
| F-086 | Educational mini-games and interactive adventures | PS: Ad (stages) | PS: Ab (map journey) | Kids ask for more games (internal notes; unverified) | Skill-linked games tied to curriculum outcomes | All 4 | Kids, teens | P1 | 12 | Not found |

## G2. Out of scope until counsel and the board decide (R-08)

Owner policy: DIGITAL rewards only until counsel has reviewed each market. The rows below are parked, not planned. Rewards must also never attach to Quran text (no Quran copies as rewards). Fiqh statements about prizes are attributed to the fatwa pages cited in file 12 s4 (IslamQA, SeekersGuidance, IslamWeb) and scholars differ.

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-084 | Prize-bearing tournaments and memorisation championships (digital recognition only; prizes out of scope) | NS | NS | Contest, prize and sweepstakes law untested in any market | Skill-based, free entry, no chance prizes; counsel required per market | Shared | All | Out of scope | 12 | Not found |
| F-085 | Physical gifts and rewards | NS | NS | Shipping to minors, contest law: not researched | Out of scope: digital rewards only until counsel reviews each market and the board decides. No physical gifts, no Quran copies as rewards | Shared | Kids, adults | Out of scope | 12 | Not found |

## H. Safety, privacy, accessibility, access (shared; all are release gates)

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-090 | No ads and no behavioural tracking SDKs in child accounts | LQ: ads present incl. inappropriate. Ad: Android ads/SDKs per tracker (iOS label says none) | Ya, Du, Ka labels show tracking | W4; W7 | No third-party ad SDKs; published SDK list | All 4 | Kids | P0 Gate | 02a W4; 02b W7 | Not found |
| F-091 | Voice and audio data handling | Ta: recordings used for training, opt-out | Ya: audio collected and linked to identity | W5 | Opt-in only; no training on child audio; retention limit; region-pinned processing for schools | All 4 | All | P0 Gate | 02a W5; 02b W7; 13 | Not found |
| F-092 | Verified parental consent and age assurance | NS | NS | Saudi PDPL: no age threshold found in the Executive Regulations as summarised by one law firm (some secondary sources say 13; Arabic text not read); guardian consent via regulations Art. 13; 18 from the Child Protection Law; COPPA amended rule compliance date 2026-04-22 | Consent flow adjustable per country | Shared | Kids, parents | P0 Gate | 13 | Partial: parent role, child profiles with an age band and no birth date (GuardianChildApiTest); versioned consent with withdrawal (ParentConsentTest); email-confirmed consent is an interim placeholder until counsel chooses the method (file 38); no switch to keep parent sign-up off (plan 20 G-2) · **Verified (tests pass) at 5d3a22e** |
| F-093 | Child-safe AI conversation and moderation | NS | NS | EU AI Act Annex III covers specific education uses (admission, evaluating learning outcomes, level of education, monitoring cheating); whether an AI tutor or recitation scoring falls in scope is for counsel. Digital Omnibus adopted: Regulation (EU) 2026/1744, in force 2026-07-27; Annex III date 2027-12-02; duty to tell users they talk to AI from 2026-08-02 (Partially verified, see 13 s1) | Moderated, age-banded AI, logs under privacy controls | Shared | Kids, teens | P0 Gate | 13 | Not found |
| F-094 | Role-based access, verified teacher and scholar identity | NS | NS | none | RBAC, identity verification, background-check policy | Shared | All | P0 Gate | 13 | Partial: 4 roles (student, parent, tutor, admin) with panel isolation; API tokens expire after 30 days; panel sessions 30 min idle and 8 h absolute (StaffSessionLimitsTest); no scholar role, no identity verification, no MFA · **Verified (tests pass) at 5d3a22e** |
| F-095 | Accessibility (WCAG 2.2 AA, screen-reader Arabic, dynamic type) | NV in all five | NV/NS in all eight | No vendor documents it (W16, 02b W10) | Build and test, publish a statement | All 4 | All | P0 | 02a W16 | Partial (O-084: labels and touch targets in many places; no skip link, no reduced-motion handling on mobile; audit open) |
| F-096 | Low-bandwidth and offline | FS: Ad, Gr (vendor). NS: Ta | FS: Pi, Th | Mixed | Offline packs per accent and per surah | QM AM | All | P1 | 02a row 34; 02b row 22 | Shell (offline_packs flag off) |
| F-097 | Web parity | NV for all five (no web app found) | Du FS. PS: Ab, Ka, Pi | W17 | Full web apps for both products | QW AW | All | P0 | 02a W17; 02b row 2 | Partial: two web sites chosen by host name (Lisan Pro, Lisan Quran), each with its own home page, and pages of the other app redirect to the sister site (TwoSitesTest); feature parity with mobile not reached; no browser end-to-end tests · **Verified (tests pass) at 5d3a22e** |
| F-098 | Free core and fair pricing, with scholarship path | Free: Ad, Gr. Paid: Ta ($99/yr), Qy (lifetime to $199.99), LQ ($48.99-67 lifetime) | Du free + Super; Ka $95.99/yr; Pi ~$164.99/yr (unconfirmed) | W2 cost barrier | Free core, results never paywalled, school and family tiers, scholarships | Shared | All | P0 | 02a W2; 15 | Not found |
| F-099 | Prophet and Companion depiction guideline | NS | NS | No consensus found; app examples withdrawn | Scholar-reviewed content guideline before any character art | Shared | Kids | P0 Gate | 04 | Not found |

## I. Platform basics found in our build but not in the reference-app lists (added from file 33)

Competitor columns are Not Verified: these rows were not in the reviewed feature lists.

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-100 | Account security basics: password reset, email verification, token expiry and rotation | NV | NV | Our API tokens never expire; no reset or verification (33 O-004, O-008) | Reset and verification on all surfaces; expiring, revocable tokens; device list | All 4 | All | P0 Gate | 33 s2.1, s4 | Partial: tokens expire after 30 days (DayOneSafetyTest); email verification with signed links valid 60 minutes, branded per site, in the user's language (VerificationEmailTest); no password reset, no MFA, no device list · **Verified (tests pass) at 5d3a22e** |
| F-101 | Learner-teacher chat with moderation, reporting and blocking | NV | NV | Our chat has throttling only; no report, block, filter or retention rule (33 O-067, O-069) | Moderated class chat; no unsupervised 1:1 adult-child chat; guardian visibility for under-13s; retention limit | All 4 | All | P0 Gate | 33 s4 | Partial (chat built; moderation Not found) |
| F-102 | Payments, refunds and VAT invoices | NV | NV | Sandbox only; seller VAT and CR are placeholders (33 O-071, O-090) | Real gateway after approval; family, school and scholarship plans (F-098) | All 4 | Adults, parents, institutions | P1 | 33 s2.8 | Built (sandbox; ZATCA phase-1 invoice, refunds) · **Verified (tests pass)** (O-071 to O-076) |
| F-103 | Server-driven feature flags per app, user and tenant | NV | NV | Mobile flags are build-time only; server flags are read by no code (33 O-089) | Flags held on the server per app profile so a release can switch features without a new build | Shared | Operators | P1 | 33 s2.11 | Not found |
| F-104 | Real per-app differentiation (app profile) | NV | NV | AM and QM differ only by name, id and one tile; no separate web apps (33 s1) | App profile record per app: navigation, home modules, content scope, branding; backend enforces the app's scope | All 4 | All | P0 | 33 s1; plan 20 | Partial: app profile per app (`LISAN_APP`, brand colour per app, AppProfileTest), two web sites by host, two mobile builds with distinct design v5 (commit 55cca24); the backend does not yet limit content or features per app, and server flags per app are not built (F-103) · **Verified (tests pass) at 5d3a22e** |


## J. Features in the brief that had no row (added 2026-12-09, Wave 0 check against brief sections 5.1 to 5.8)

Competitor columns are Not Verified: these were not in the reviewed feature lists.

| ID | Feature | Quran refs | Arabic refs | Identified weakness | Proposed unified feature | Surfaces | Audience | Pri | Evidence | Our build |
|---|---|---|---|---|---|---|---|---|---|---|
| F-105 | Lesson player (video with chapters and playlist, transcript, captions in English and Arabic, vocabulary, exercises, materials, sources and reviewer shown, resume) | NV | NV | Our lesson page shows one optional video link and placeholder text; seeded lessons have no video (33 O-015) | One player built once for both apps; content stays DEMO until reviewed | All 4 | All | P0 | brief 5.4, 5.8; 33 O-015 | Partial (O-015: one optional iframe, no video in the seed) |
| F-106 | Islamic beliefs (aqidah) | NV | NS | Doctrinal differences need board handling | Structure only until the board approves content; sources and school shown | QM QW | All | P0 Gate | brief 5.1 | Not found |
| F-107 | Family responsibilities and community relationships | NV | NS | none | Scenario lessons with a source per teaching | QM QW | Teens, adults | P1 | brief 5.1 | Not found |
| F-108 | Contemporary Islamic topics | NV | NS | Contested topics; high review need | Board-approved topic list; differences of opinion labelled | QM QW | Teens, adults | P2 Gate | brief 5.1 | Not found |
| F-109 | Scholar portal | NV | NV | Brief asks for dedicated teacher, parent, scholar and institutional portals | Review queue, escalated questions, own profile and credentials | Shared (web) | Scholars | P0 | brief 5.8, 5.3 | Not found |
| F-110 | Expert scheduling, availability and on-demand assistance | NV | PS: Ab (bookings on site) | none | Availability calendar, booking, voice, video and text sessions | All 4 | All | P1 | brief 5.3 | Shell (O-047: `expert_booking` screen, off) |
| F-111 | Teacher and scholar performance evaluation, feedback and reporting | NV | NV | none | Ratings, learner feedback, admin review | Shared | Admins, learners | P1 | brief 5.3 | Not found |
| F-112 | Classrooms, academic year, grade programmes, progression and promotion | NV | NV | none | Academic structure per institution | Shared (web) | Schools | P1 | brief 5.4; 33 O-024 | Not found |
| F-113 | Learning objectives and prerequisites | NV | NV | none | Objectives per course and lesson; prerequisite rules enforced on the server | Shared | All | P1 | brief 5.4 | Partial (O-014 course outcomes; O-019 read-side sequential unlock) |
| F-114 | Challenges, missions, team and cooperative activities, Ramadan and seasonal challenges | NV | NV | Must avoid manipulative mechanics (12) | Digital-only, time-boxed challenges; teams by teacher or parent | All 4 | All | P1 | brief 5.5; 33 O-050, O-059 | Not found |
| F-115 | Tracking analytics for parent, teacher and institution dashboards (learning time, strengths and weaknesses, recommendations, attendance, class and institutional analytics) | NV | NV | none | One analytics layer feeding the three dashboards, scoped by permission | Shared | Parents, teachers, institutions | P0 | brief 5.6; 33 O-062 | Partial (O-060 progress summary; O-061 tutor roster) |
| F-116 | Text-to-speech, speech-to-text and real-time translation | NV | NV | Original Quranic Arabic must stay distinct from translations | Separate speech service; translation never shown as Quran text | All 4 | All | P2 | brief 5.7; 33 O-035 | Shell (O-035: `voice_commands` flag only) |
| F-117 | Separate experiences for children, teenagers and adults | PS: Ad (child UI) | NV | none | Age-band-driven navigation and content scope | All 4 | All | P1 | brief 5.8; 33 O-048 | Shell (O-048: `kids_mode` screen, off) |

## Status summary (2026-12-09, Wave 0, commit 5d3a22e)

Shell rows count as Partial. F-042 is merged into F-096 and not counted. F-084 and F-085 are out of scope.

| Section | Rows counted | Done | Partial | Not started |
|---|---|---|---|---|
| A Quran text and reading | 12 | 0 | 3 | 9 |
| B Tajweed, recitation, hifz | 11 | 0 | 3 | 8 |
| C Arabic learning | 15 | 0 | 7 | 8 |
| D Islamic content | 11 | 0 | 0 | 11 |
| E AI, experts, pipeline | 7 | 0 | 4 | 3 |
| F LMS and institutions | 7 | 0 | 3 | 4 |
| G Gamification | 5 | 0 | 2 | 3 |
| H Safety, privacy, access | 10 | 0 | 5 | 5 |
| I Platform basics | 5 | 0 | 4 | 1 |
| J Added from the brief | 13 | 0 | 6 | 7 |
| **Total** | **96** | **0** | **37** | **59** |

Before Wave 0 the owner counted 32 partial and 52 not started (84 rows, F-042 included). The difference: F-042 merged (-1 partial) and 13 rows added in section J (+6 partial, +7 not started).

---

## Gaps in this register (v1)

1. **Row coverage is driven by the 13 apps reviewed.** Muslim Pro, Quran.com's app and others were not researched; the register is not exhaustive of the market.
2. **No apps were run.** Everything is store text, vendor pages, trackers and a few reviews.
3. **Rows F-050 to F-059** (the new content areas) have no competitor evidence either way and no verified source licences. They are product requirements first and content-sourcing tasks second.
4. **Priorities are proposed**, not agreed. Owner approval is needed.
5. **Duplicates removed**: F-042 and F-096 overlap on offline; keep F-096 as the cross-app row and fold F-042 into it at v2.

## Change log
- 2026-12-09 (R-04, R-05, R-07, R-08, R-16, R-21): added 'Our build' column from file 19; added F-058A madhhab policy gate and amended F-057/F-058 (side by side; per-madhhab filter optional); moved F-084 and F-085 to section G2 (out of scope until counsel and board decide); F-092 Saudi wording and F-093 EU AI Act updated; F-043 Kaleela 10 labelled as course languages. Evidence statuses unchanged.
- 2026-12-09 (P0-06): rebuilt the 'Our build' column from file 33 with O-nnn references; corrected F-001 (Quran data file absent), F-038 (high-risk Jitsi default), F-074 (certificates Not found), F-080 (Partial, no badges), F-081 (fails gate: default-on for children), F-092, F-094; added section I (F-100 to F-104) for platform rows found in our code; removed 96 stray carriage returns that split table rows. Competitor evidence unchanged.
- 2026-12-09 (owner item 6): Built cells labelled Verified (tests pass) from the backend test run recorded in file 33.
- 2026-12-09 (Wave 0): Phase 1 and design v5 cells rewritten from the code at 5d3a22e; definition of done recorded; unused numbers explained; F-042 merged into F-096; section J (F-105 to F-117) added from a check against the brief; status summary with exact counts.
