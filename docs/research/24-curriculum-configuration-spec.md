# 24 Curriculum Configuration Spec (P0-08)

Date: 2026-12-09. Requirements only; no code or migrations. Derived from file 11 (country roadmap), file 19 (current build), file 20 (plan). Evidence status per file 11: nearly all authority claims are Unverified; where I add my own reasoning it is marked "design". V/P/U as in file 11.

## 1. What file 11 tells us (inputs)

- Most countries do not accredit apps. Gates are textbook/curriculum approval, procurement, school and teacher licensing, and data law. No public app-approval route in KSA, GCC, Pakistan (U) .
- Approval in one country does not transfer to another. So approval state must be per jurisdiction, not per content item globally.
- Curriculum owners seen: KSA MoE (U); UAE MoE/KHDA/ADEK (P for ADEK digital policy only); Pakistan provincial textbook boards, SNC, five madrasa boards plus ITMP (P/U); Malaysia KPM KSSR/KSSM and Pendidikan Islam (U), KDN for Quran text licensing (P); Indonesia Kurikulum Merdeka, BSKAP, Kemenag madrasah, LPMQ tashih (P/U); UK has no approval list, schools choose, DfE guidance and EdTech Evidence Board are voluntary (P); US adoption is state/district, mostly core subjects (U).
- Qualification systems differ: HEC deeni sanad equivalence is a student service, not an app (P). Ijazah must not be issued by software (file 11, doc 04).
- Languages: English, Arabic first; Urdu, then Indonesian and Turkish (file 20). Malay not planned yet.

## 2. Data model concepts needed

| Concept | Purpose | Notes |
|---|---|---|
| Country/jurisdiction profile | Root for rules: legal region, data-residency flag, default languages and scripts, calendar type (Gregorian/Hijri), week start, currency, age-of-consent thresholds, allowed content categories | Hierarchical: country, state/province (Pakistan provinces, Malaysian states, US states), authority |
| Authority / board | Body that owns a curriculum or exam (e.g. MoE, provincial board, Wafaq, Kemenag) | Fields: name, type (ministry, textbook board, exam board, regulator), website, notes; sectarian affiliation recorded neutrally |
| Curriculum framework (version) | A named, versioned framework per authority (e.g. a national Islamiyat syllabus), with effective dates and source reference | Versioned because syllabi change; never overwritten |
| Grade band / stage | Local stage names and age ranges (key stage, grade, year, darjah, kelas) | Mapping table to a common internal age band used for child-safety rules |
| Subject | Localised subject (Quran recitation, Islamic studies, Arabic as language) with school-type applicability | Subject names per language |
| Learning outcome / standard | Atomic, coded statements within a framework, with parent-child hierarchy, grade band, subject | Authority's own codes retained; text stored as given (copyright to confirm, U) |
| Outcome-to-content mapping | Many-to-many link from our course/module/lesson/quiz item to outcomes, with coverage level (introduces, practises, assesses) and reviewer | Supports "which of our lessons cover standard X in country Y" |
| Assessment rules | Pass mark, attempts, weighting, grading scale (percent, letters, GPA, bands), promotion rules, retake limits, exam vs continuous assessment, mastery thresholds | Per school or board, versioned |
| Academic calendar | Academic year, terms/semesters, holidays, Ramadan schedule changes, Hijri/Gregorian display | Per school, defaulted from country |
| Teacher qualification flags | Declared and verified credentials (teaching licence, tajweed or ijazah held, subject authority) per teacher; scope of what they may teach/assess | Verification workflow is an admin task; we store flags, we do not judge ijazah validity |
| Certificate templates | Per authority or school: layout, language/script, signatories, wording (completion vs equivalence disclaimer), Open Badges mapping, serial/verification URL | Must carry "not an ijazah / not an accredited qualification" wording unless an authority permits otherwise (design) |
| Language and script settings | Per jurisdiction and per course: UI language, content language, script (Uthmani, Indo-Pak/IndoPak Quran script, Nastaliq for Urdu, Rumi/Jawi for Malay), numerals, RTL, diacritics policy, transliteration | Quran script variants are a content licensing matter too (U) |
| Content approval status per jurisdiction | For each content item and jurisdiction: not submitted, submitted, approved, rejected, withdrawn, with authority, reference number, date, expiry, evidence file | Core of "approval does not transfer" |
| Madhhab/perspective tagging | Which school(s) of thought a fiqh item represents; per-jurisdiction display defaults (e.g. a 'Shafi'i-only official stance in Malaysia' is UNVERIFIED, no source; display defaults are an optional view only, the policy is four Sunni schools side by side and Ja'fari blocked until Ja'fari scholars sit on the board) | Aligns with file 20 decision 4 |
| School / organisation | Tenant with jurisdiction, school type (public, private, Islamic, madrasa, international), chosen framework(s) and board | Does not exist today |
| Class / section / term | Group of students in a grade band for a term | Maps to LMS standards rosters (file 22) |
| Policy flags | Feature switches by jurisdiction: religious instruction allowed, public-school mode (US/UK), social features, AI features, leaderboards | Matches app-profile idea in file 20 |

## 3. Configurable versus code

| Configurable (data, no deployment) | In code |
|---|---|
| Country, authority, framework, grade bands, subjects, outcomes and mappings | The engine that evaluates rules (unlock, grading, promotion) |
| Grading scales, pass marks, attempts, weights | Grade-calculation primitives and validation |
| Calendar, terms, holidays | Date arithmetic, Hijri conversion |
| Certificate templates and wording | Rendering pipeline, signing, verification, Open Badges issuance |
| Approval status and evidence | Workflow state machine and permissions |
| Language/script options per jurisdiction | Fonts, RTL layout, text-shaping support (e.g. Nastaliq) |
| Feature policy flags per jurisdiction | Feature implementations and child-safety gates |
| Teacher qualification types | Access-control checks using those flags |

Principle (design): rules that vary by authority are data with versioning and an audit trail; compliance-critical enforcement (child safety, consent) stays in code and is not overridable by a school admin.

## 4. Fit with existing tables and gap list

Existing (file 19): courses, course_modules, lessons, course_materials, quizzes, quiz_questions, quiz_attempts, certificates (stub, no PDF), cohorts, enrollments, tracks, dialects, session_attendances, users with roles student/tutor/admin.

| Need | Existing | Gap |
|---|---|---|
| Country/authority/board | none | New concepts (country profile, authority, framework) |
| Grade band/subject | `tracks` (Pro/Quran) is a product split, not subject or grade | Add subject and grade band; keep tracks as app scope |
| Outcomes | Objectives "not confirmed in schema" (file 19) | Outcome registry and mapping to lessons/quizzes |
| Courses/modules/lessons | Built | Need framework/grade/subject tags and version fields; locale of content; content-language per item |
| Quizzes | Built, with attempts and points | Need outcome tags per question, grading scale, assessment rules, assignments and exams (not found) |
| Certificates | table + model, PDF not built | Templates per authority, serial verification, Open Badges 3.0, wording rules |
| Academic year/terms | none | New calendar model; cohorts are time-bound but not an academic year |
| Teacher qualifications | `tutor_profiles`; no verification (file 19) | Qualification and verification model |
| Approval per jurisdiction | Phrase "reviewed" flag only | Per-jurisdiction approval workflow and evidence |
| Schools/classes/parents | none (not found) | Organisation, class, guardian models (G7, G8 in design notes) |
| Language/script | 2 locales, Urdu disabled | Script and font settings, more locales |
| Content traceability (source, grade, madhhab) | Not found | Needed before approval workflows are meaningful (file 20 Phase 2) |

## 5. Open questions (depend on real authority requirements)

| Question | Status |
|---|---|
| Does any target authority publish a machine-readable curriculum or outcome codes we may reuse and under what licence? | Unverified |
| KSA MoE: are third-party materials allowed in schools, and what does "Minimum Standards for LMS" require (contents not read)? | Unverified |
| Pakistan: current status of Single National Curriculum for Islamiyat and madrasa boards; which board syllabi we must map | Unverified |
| Malaysia: KPM Pendidikan Islam and Jawi curriculum documents, tauliah requirements for teachers, state-level religious authority | Unverified |
| Indonesia: tashih requirement scope (Quran text only, or also learning materials); Kemenag madrasah curriculum | Partially verified for LPMQ tashih; rest Unverified |
| UAE: whether ADEK/KHDA require vendor listing or content approval for third-party apps (a commercial claim of fees is unsupported, do not use) | Unverified |
| UK/US: whether Islamic schools expect mapping to a national framework (e.g. Islamic studies GCSE/A-level specs, US state standards) | Unverified |
| Who may issue completion certificates and with what wording; any restriction on "Quran teaching" certificates | Unverified |
| Whether schools or authorities consider themselves consent authority for children's data | Unverified (see doc 13) |
| Hijri versus Gregorian academic calendars by country and school type | Unverified |
| Teacher credential recognition (ijazah, HEC equivalence, licence) | Partially verified for HEC deeni sanad fee (file 11), otherwise Unverified |
| Cost and timeline of any approval | not publicly stated |

## 6. Recommended sequencing (design)

1. Phase 0: confirm questions above with public documents only; pick two pilot jurisdictions only when the owner decides markets (decision 9 still open).
2. Phase 2: build source/version/approval fields on content, since approval status depends on them.
3. Phase 8: add jurisdiction, framework, outcome mapping, assessment rules, calendar, certificate templates, in that order, after organisations and classes exist.
4. Start with outcome mapping for one framework end to end, to test the model before generalising.

## Change log
- 2026-12-09 (R-07, R-20): Malaysia stance marked Unverified; madhhab display default aligned with owner policy. Statuses unchanged.
