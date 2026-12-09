# 30 Children's Data Protection Impact Assessment (DPIA)

**STATUS: DRAFT v1 for counsel and DPO review. Date: 2026-12-09. Not legal advice. Nothing here is a final legal conclusion; legal bases and risk ratings are proposals.**

Structure follows the UK ICO DPIA template steps (describe processing, consultation, necessity and proportionality, risks, mitigations, sign-off) and the Children's Code expectation that a DPIA address children's best interests. Equivalents (all background knowledge, Unverified unless stated; see doc 13 for sources): GDPR / UK GDPR Art. 35 (DPIA, GDPR text not re-read this pass); COPPA has no DPIA but requires a written security programme and retention policy (P, doc 13); Saudi PDPL: draft amendments would require a DPIA where minors' data is processed (P, not adopted as of source; doc 13); India DPDP: DPIA duty only for Significant Data Fiduciaries (U); Indonesia PDP Law has impact assessment for high-risk processing (U).

## 1. Description of processing
Two web and two mobile apps (Quran learning, Arabic learning). One parent account, linked child profiles, one XP total shared across both apps; progress and leaderboards per app. Children use the apps for learning; parents manage consent, payments and data rights. Optional features (voice recitation scoring, AI tutor chat, teacher classes) are off by default for under-13s. Markets: KSA, UAE, EU/UK, US, Malaysia, Indonesia, Pakistan, India (doc 11, 13).

## 2. Data inventory, purposes, lawful basis (proposal)
Lawful basis is a proposal for counsel. "Consent" = verified parental consent (doc 13 section 3).

| Data | Subject | Purpose | Proposed lawful basis (GDPR-style) / equivalent | Retention (doc 13 s5) | Recipients |
|---|---|---|---|---|---|
| Account: parent name, email, password hash, verification evidence | Parent | Account, consent, notices | Contract; legal obligation for consent records | Account life + 30 days; consent record 6 years | Auth, email vendor |
| Child profile: nickname, birth year (see DOB note below), avatar, language | Child | Personalise, age gating | Parental consent (Art. 8) / guardian consent (PDPL Art. 13) / VPC (COPPA) | Account life | Hosting |
| Progress and XP (per app, shared XP total) | Child | Learning, rewards | Consent; contract performance for parent | Account life; archive after 12 months inactive | Hosting |
| Leaderboard entries (per app) | Child | Motivation | Consent, opt-in separate | Period + 30 days | Hosting |
| Voice/audio recitations | Child | Pronunciation scoring | Explicit parental consent; no voiceprints | Delete after scoring; opt-in clips max 90 days | Scoring service; any AI vendor |
| AI/chat messages | Child | Tutoring, safety | Consent; safety legitimate interest (to assess) | 30 days | Model API vendor |
| Location | Child | Not collected; coarse country from IP transient only | n/a | not stored | CDN |
| Device ID, push token, app version | Child/parent device | Delivery, security | Legitimate interest / consent where required | 30 days after logout | Push provider |
| Security logs | Both | Security, abuse | Legitimate interest | 90 days to 12 months | Hosting |
| Payments (parent) | Parent | Subscriptions, card verification | Contract | Processor holds card; invoices per tax law | Payment processor |
| Support messages | Parent | Support | Contract/legitimate interest | 12 months | Helpdesk |

Date of birth versus year of birth (R-10): the repo CURRENTLY stores `student_profiles.date_of_birth` (nullable full date) and `guardian_name` (backend migration 2026_11_29_170000_create_catalog_tables.php line 37, read 2026-12-09), while this DPIA and file 31 assume year of birth only. Proposal for counsel: data minimisation, i.e. collect year of birth or an age band only and discard any full date after computing the age band, unless counsel finds a need for the full date. Until decided, the inventory above describes the target, not the current build.

Special-category note: Quran learning may reveal religious belief (special category under GDPR Art. 9, background U); treat as sensitive, explicit consent, no profiling by religiosity, no advertising. Consent wording for counsel is in file 31 (checkbox 6).

## 3. Necessity and proportionality
- Data minimised: no precise location, no contacts, no photos, no real names displayed, no advertising IDs.
- Voice: on-device scoring preferred; server scoring deletes raw audio.
- Shared account across two apps is necessary for shared XP; scope of sharing disclosed in one notice (doc 31); only XP total crosses apps, not detailed progress, unless the parent enables it (design proposal).
- Best interests of the child assessed against engagement design (no streak shaming, no loot boxes, doc 13 s2).

## 4. Consultation
To do: parents and children user research; Islamic scholars board (doc 04); school partners; DPO; counsel per market; Arabic reviewer. Record outcomes here.

## 5. Risks to children, mitigations, residual risk
Likelihood/severity: L/M/H, proposed by drafter, to be re-rated by DPO.

| # | Risk to child | L | S | Mitigations | Residual (proposed) |
|---|---|---|---|---|---|
| 1 | Child registers without genuine parental consent | M | H | Parent-first account; card-based verification (doc 13 s3); neutral age screen | Medium |
| 2 | Voice recordings misused, leaked or used to train models / identify the child | M | H | On-device scoring; delete after scoring; no voiceprints; vendor no-training/zero-retention; encryption; regional processing | Low-Medium |
| 3 | Cross-border transfer of child data (KSA, India, Indonesia rules) | M | M | Regional hosting (doc 13 s4), SCCs/risk assessment, pseudonymous AI calls | Medium until counsel confirms |
| 4 | Contact by strangers or peers; grooming; bullying via chat | L | H | Chat off by default, preset phrases, teacher-moderated only, report/block, moderation | Low |
| 5 | Harmful or wrong AI religious content; unsafe emotional disclosure | M | H | Grounded corpus, classifiers, referral to scholar/parent, safeguarding protocol, red-team | Medium |
| 6 | Dark patterns, excessive screen time, streak pressure; shared XP creating cross-app pressure | M | M | No shaming, grace days, break nudges, parent time limits | Low-Medium |
| 7 | Public ranking exposing children; competition among minors in religious learning | M | M | Opt-in, anonymised, per-app, class-scoped leaderboards; no public ranking | Low |
| 8 | Profiling of religious learning level or behaviour | L | M | No ads, no profiling beyond learning personalisation, no sharing | Low |
| 9 | Parent account compromised, exposing children's data | M | H | MFA for parents (recommended), rate limiting, breach plan | Low-Medium |
| 10 | Deletion not completed across both apps and backups | M | M | Single deletion job across apps; backup expiry 35 days; notice | Low |
| 11 | Account sharing across the two apps leaks activity or personal data between them | L | M | Per-app data separation; only XP shared; disclosed in notice | Low |
| 12 | Payments by minors / prize or gift data | L | M | Parent-only purchases, parental gate, no loot boxes; addresses from parents only | Low |
| 13 | Data disclosed to school/teacher beyond need | L | M | Role-based access, logged, parent visibility | Low |
| 14 | Children below legal age in a market where law is unsettled (Pakistan, Malaysia, Indonesia, UAE detail) | M | M | Apply COPPA/GDPR-grade baseline everywhere | Medium |

## 6. Children's Code and rights checks (UK ICO 15 standards, summary, P)
Best interests; DPIA; age-appropriate application; transparency; detrimental use; policies and community standards; default settings; data minimisation; data sharing; geolocation; parental controls; profiling; nudge techniques; connected toys (n/a); online tools. Record Pass/Fail per standard once builds exist.
Rights: access, deletion, correction, withdrawal; process via parent dashboard, with child able to ask; response times to be set by counsel per market.

## 7. Open items
Counsel confirmation of lawful bases, age thresholds and transfer mechanisms per market; whether leaderboards count as disclosure; whether UK/EU AI Act high-risk classification applies (doc 13); outcome of KSA draft amendments; vendor list and DPAs.

## 8. Sign-off (blank)
| Role | Name | Decision | Date | Signature |
|---|---|---|---|---|
| DPO / privacy lead | | | | |
| Product owner | | | | |
| Security lead | | | | |
| Legal counsel (per market) | | | | |
| Safeguarding lead | | | | |
| Scholar board representative | | | | |
Review date: ______  Next review trigger: new feature, new market, new vendor, law change.

## Change log
- 2026-12-09 (R-10, R-18): date of birth vs year of birth reconciled (current repo field described, minimisation proposed for counsel); pointer to religion consent wording in file 31.
