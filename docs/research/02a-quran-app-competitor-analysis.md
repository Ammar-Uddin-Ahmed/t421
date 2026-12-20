# 02a - Quran App Competitor Analysis (verification pass)

Date of research: 2026-12-09. All "seen" dates are 2026-12-09 unless stated. Scope: Adnan the Quran Teacher, Tarteel AI, Al Quran (Tafsir & by Word), Quranly, Learn Quran Tajwid.

## 0. Method, limits and honesty notes

- Sources used: Apple App Store US listings (fetched directly), third-party trackers (AppGoblin, APKMirror, JustUseApp, MWM, AppFollow), vendor help centers and sites, one arXiv paper. Evidence is almost entirely store listings and vendor text.
- **What I could NOT do:** I could not load Google Play pages (the fetch returned only a page title), so Android ratings, install counts and Data Safety sections are not first-hand. I could not load tarteel.ai, learn-quran.co, or the full privacy policies of Tarteel, Quranly, Learn Quran Tajwid (pages returned only titles, 404/410). I did not install, sign up for or run any app, so UI/UX, accessibility and actual speech accuracy are NOT tested by me. User-complaint evidence is a small sample of visible reviews, not a count of the whole population.
- Statuses: **Verified** = seen on a primary source (store listing/vendor page) or two agreeing sources. **Partially verified** = one secondary source, or vendor-claim-only, or sources conflict. **Unverified** = three attempts failed or no evidence found.
- Claim-strength vocabulary used for religious authenticity: **Formal accreditation** (issued by a named authority, checkable) / **Scholarly endorsement** (named scholars or bodies publicly vouching) / **Human-reviewed** (a described human review process) / **Vendor claim** (the developer says it, no checkable evidence).
- Important: **none of the five apps showed formal accreditation** in anything I could access.

## 1. Per-app sections

### 1.1 Adnan the Quran Teacher (عدنان معلم القرآن) - TAG Media for Advertising Agency

| Item | Finding | Status | Source / date |
|---|---|---|---|
| Developer | TAG MEDIA FOR ADVERTISING AGENCY | Verified | [S1] |
| Platforms | iPhone, iPad, iPod, Mac (M1), Apple Vision, Apple TV (tvOS 10+) listed on App Store; Android (com.tagmedia.adnan). No web app found. | Verified (iOS); Partially (Android, via tracker [S2]) | [S1][S2] |
| UI languages | English, Arabic (App Store) | Verified | [S1] |
| Price | Free; no IAP listed on iOS. Tracker [S2] says Android is "ad-supported, 0% IAP". | iOS free: Verified. Ad status: **conflicting** (see 1.1.2) | [S1][S2] |
| Rating (iOS US) | 4.3 from 3.1K ratings | Verified | [S1] |
| Rating/installs (Android) | Tracker: 4.57 from 59K, 11.6M+ installs, last store update 2024-08-19 (an earlier tracker snapshot said 9.9M+, 4.41 from 57.5K) | Partially (third-party) | [S2][S3] |
| Latest iOS version | 10.4, 08/15/2024 (leaderboard fix). One AppFollow snippet mentions an update on 7 Sep 2025 - unresolved conflict | Verified for 10.4; Sep 2025 Unverified | [S1][S4] |
| Target age | 3-12 (vendor); App Store age rating 4+ | Verified (vendor claim) | [S1][S5] |
| Quran text basis | "Digital version approved by the King Fahd Printing Press Complex"; developed in partnership with Maknoon Association for Quran memorisation | **Vendor claim** (store text; I did not check against KFGQPC or Maknoon) | [S5] |
| Curriculum | "Aligned with Saudi and Gulf school curricula"; King Khalid Prize 2021 (development-partners track) | Vendor claim (award/curriculum not independently checked) | [S1][S5] |
| Privacy label (iOS) | Data collected: none; not linked, not collected. Apple states labels are developer-supplied and unverified | Verified (label); accuracy of label Unverified | [S1] |
| COPPA/GDPR statement | None found in listing or sources | Unverified | - |
| Offline | Six juz bundled; long surahs downloaded on request; works without internet after download | Verified (vendor) | [S1][S5] |
| Size | 358.1 MB (iOS) | Verified | [S1] |

**Feature list (one per line):**
1. Full Quran, 30 juz, child-oriented UI [S1]
2. 114 surah-specific backgrounds [S1]
3. Six game-like stages [S1]
4. Verse or clip repeat, 1-20 times [S1]
5. Stars, bonus points, encouragement effects [S1]
6. Per-surah progress tracking [S1]
7. Child profiles with avatars, personal progress [S1]
8. Parent/child control panel [S1] (detail of "comparisons between children" is in internal notes only: Unverified)
9. Leaderboard via Game Center (iOS) [S1]
10. Quick jump between verses; three selection colours [S1]
11. Adhkar room (12+ duas/hadiths) [S5]
12. Arabic alphabet section [S1]
13. Multiple reciters since v10.1 (Feb 2024); version notes name Al-Minshawi with and without child voice, Muhammad Ayoub, Abdul Basit, Ali Al-Hudhaifi [S1]
14. Offline operation with on-demand downloads [S1]

**1.1.2 Ads conflict (important):** the store label says no data collected, and internal notes say "ad-free". AppGoblin lists the Android build as "Ads: Yes" with Google, Facebook, Firebase and Sentry SDKs [S2]. I cannot confirm this from Google Play. Treat "ad-free" as **Unverified** and plan the product on the assumption that Adnan's Android build may show ads and uses third-party SDKs in a children's app.

**Voice/recitation:** Pre-recorded reciter audio and a child's voice only. No speech recognition found. Status: Verified (absence of ASR is from listing features; not exhaustively tested).

**Tafsir/translation:** None found in listing. Not a study app. Status: Verified from listing text.

**Fiqh/madhhab:** Nothing stated. Content is Quran text and short adhkar; Saudi/Gulf alignment implies Sunni context but this is my inference, not stated.

**Institutional/teacher:** Parent panel only; no teacher/class/school dashboard found. Partially verified (absence).

**Complaints with evidence:** leaderboard technical issues (fixed in v10.4 release notes, [S1]); "no sound since July" and request to disable the child voice after the reciter (single reviews via search summary, [S6]); iPad update request [S7]. Internal-note claims "few reciters", "alphabet lacks letter forms/sounds", "photo bugs", "mini-games requested" are **Unverified** (and "few reciters" is out of date, see item 13).

### 1.2 Tarteel AI (Tarteel Inc.)

| Item | Finding | Status | Source |
|---|---|---|---|
| Developer | Tarteel Inc. | Verified | [S8] |
| Platforms | iPhone/iPad (iOS 15.1+), Mac (M1), Apple Vision. Android listing referenced only by Similarweb. Web: could not verify | iOS Verified; Android Partially; Web Unverified | [S8][S9] |
| UI languages | English + 11: Arabic, French, German, Hausa, Indonesian, Malay, Portuguese, Russian, Spanish, Turkish, Urdu | Verified | [S8] |
| Price (seen 2026-12-09) | Free with IAP: Monthly $12.99, Annual $99.00; a second pair Monthly $19.99, Yearly $239.99. Free trial mentioned | Verified | [S8][S9] |
| Rating | 4.7 from 11K (US iOS) | Verified | [S8] |
| User claim | "15M+ Muslims" | Vendor claim | [S9] |
| Age | 4+ | Verified | [S8] |
| Internet | Needed for voice features ("stable internet connection") | Verified | [S8] |
| Mic/voice | Core: recitation follow-along, hidden verses with live word-level detection | Verified | [S8] |
| Detection scope | Word-level errors, skipped words, incorrect tashkeel. **No tajweed/pronunciation correction** (store text, per search summary of the listing; the direct listing fetch simply does not mention tajweed) | Verified that it is not advertised; "listed as roadmap" Partially | [S8][S9] |
| AI tech | ASR with diacritised character recognition; a 2025 paper says the team crowd-sourced data and expanded to ~9K hours of annotated private data from app users, without tajweed-specific error classification | Partially (academic paper, [S10]; I did not read its full text) | [S10] |
| Quran text/mushaf | Madani or Indo-Pak scripts, hide ayah markers; **source of the text not stated** | Script options Verified; authenticity basis Unverified (3 attempts) | [S8] |
| Scholarly review | None found | Unverified (absence) | - |
| Privacy | Collects signup details, usage data, **recitation recordings, anonymously used as AI training data**; says it does not sell or share user data; opt-out exists ("Allow AI training" in Settings, per help article snippet - Premium path; free-tier availability not verified). Under-13 / GDPR / retention: not found in the sources I could read | Partially | [S11][S12] |
| iOS privacy label | Linked: purchases, contact, user content, identifiers; not linked: user content, identifiers, usage, diagnostics | Verified | [S8] |
| Alim program | Discounted/pay-what-you-can Premium (can be $0), 48h application review, requires 2 h/month use | Verified (note: "free" is a simplification) | [S13] |
| Institutional | No teacher/school features found | Unverified (absence) | - |
| Offline | Not supported for detection (needs internet); audio offline not mentioned | Verified | [S8] |

**Features (one per line):** recitation follow-along; unlimited qari listening; voice search of verses; live mistake detection (Premium); hidden-verse mode; mistake highlight with tap-to-compare; "block progression until fixed" option; Test Mode (random start points); Smart Goals; streak/heatmap analytics; historical mistake log; Madani/Indo-Pak mushaf; hide ayah markers; translations; Alim access programme. [S8][S9] The "peeking" mode, "Al-Kahf every Friday" example, strong/weak surah bars and "Shazam for Quran" wording come from internal notes: Partially verified (voice search and hidden verses are in the listing; the rest not seen).

**Complaints with evidence:** price is the most common (reviews at ComplaintsBoard/App Store via [S14]); some reviews say it flags errors the user did not make and misses some they did; account-creation problems, crashes, inability to move subscription to a new phone [S14]. Mix of sources, sample is small.

**Naming risk (not a Tarteel product):** "Hifz AI: Tarteel Quran" (seller Muhammad Awais, id6748984824) uses Tarteel's name, claims on-device AI and tajweed comparison against a qari [S15]. It is a different developer; do not conflate. Its claims are unverified vendor claims.

### 1.3 Al Quran (Tafsir & by Word) - Greentech Apps Foundation (GTAF)

| Item | Finding | Status | Source |
|---|---|---|---|
| Developer | Greentech Apps Foundation, UK registered charity no. 1178251, donation-funded | Verified | [S16][S17] |
| Platforms | iOS/iPadOS 15+, Mac, Vision; Android (com.greentech.quran); Microsoft Store (Windows) listing exists. Web app: not found | Verified (iOS), Partially (Android: APKMirror v1.35.1 Jan 18 2026; Windows: title only) | [S16][S18][S19] |
| UI languages | iOS: English, French, German, Japanese, Polish (5) | Verified | [S16] |
| Content languages | 170+ translations/tafsirs in 60+ languages (iOS); APKMirror lists 175+ and 65+ languages (Android, Jan 2026). Word-by-word in 15+ languages. Audio translation in 10+ languages | Verified (vendor text) | [S16][S18] |
| Price | Free, "ad-free" (vendor). IAP list present: $4.99 to $999.99 with unnamed products. Likely donations but names not shown | Free/ad-free: vendor claim; IAP purpose Unverified | [S16] |
| Rating | 4.8 from 19K (US iOS) | Verified | [S16] |
| Reach | Listings claim 8-13M; gtaf.org says 7.5M+ users | Vendor claims, inconsistent | [S16][S17] |
| Privacy label | Not linked: usage data and diagnostics only | Verified | [S16] |
| Privacy policy | Charity policy: Firebase for syncing bookmarks/notes, data-protection contact, no sale of data; focuses on donations | Partially | [S20] |
| Quran text basis | **Not stated** (GitHub repo and store text do not name a source). Scripts offered: Madani, Naskh Indopak, Qaloon, Shemerly, Warsh | Scripts Verified; authenticity basis Unverified | [S16][S21] |
| Tafsir | 8 Arabic tafsirs incl. Ibn Kathir and Tabari with i'rab and asbab al-nuzul; English Ibn Kathir with Hilali commentary referenced in repo | Verified (vendor) | [S16][S18][S21] |
| Scholarly review | None stated on any page read | Unverified | [S17] |
| Offline | "Offline support" in vendor text; slow downloads Unverified | Vendor claim | [S16] |
| Institutional | None found | Unverified (absence) | - |

**Features (one per line):** translations; tafsirs; short/detailed tafsir toggle; i'rab; asbab al-nuzul; word-by-word; root/lemma/morphology/verb forms; root dictionary; 80+ reciters; audio translation; verse repeat and group playback; mushaf mode, five scripts; tajweed-coloured text; Khatmah planner (29/30 day/custom); reading goals; activity stats; streak and badges; juz/surah summaries; explore by topic; bookmarks, collections, pins, last read; per-ayah notes; sync and import/export; search (incl. Arabic root search); night mode, themes, fonts; autoscroll; copy/share. All from [S16][S18].

**Complaints with evidence:** streak loss: users on the official feedback board report resets (one at midnight after 40 minutes' reading; one lost a 316-day streak; staff said no restore tool, manual reset possible) and a "Streak Regain" feature was added in Android v1.33. Help text says streak protection requires being logged in [S22]. This **partially** supports the internal "random logouts reset streaks" claim: I found streak resets and a login dependency, but no case proving logouts cause resets. Other complaints (JustUseApp, 27 reviews, [S23]): last-read position not saved reliably; bookmark redesign confusing; search crashes on nested root searches; Arabic Ibn Kathir stopped displaying (one report); requests for more tafsirs (e.g. Qurtubi) and page-based tracking; one translation wording challenge (58:20). Users also ask to hide the streak [S22]. "Grouped tafsir covering several ayahs" and "slow audio downloads" - Unverified (3 attempts).

### 1.4 Quranly - Quranly Ltd

| Item | Finding | Status | Source |
|---|---|---|---|
| Developer | Quranly Ltd / Quranly App Ltd | Verified | [S24] |
| Platforms | iPhone, iPad, iPod (iOS 13+), Mac (M1), Vision. Android/web: not found | iOS Verified; others Unverified | [S24][S25] |
| UI language | English only | Verified | [S24] |
| Price | Free with IAP: Monthly $4.99, Annual $29.99, Lifetime $79.99 and $199.99 (two lifetime SKUs) | Verified | [S24] |
| Rating | 4.7 from 1.7K (US); another storefront 4.6/655 | Verified | [S24][S26] |
| Reach | Vendor site claims "1m+ people" | Vendor claim | [S25] |
| Age | 4+ | Verified | [S24] |
| Privacy label | Tracking: usage data; linked: email, name; not linked: purchase history, usage | Verified | [S24] |
| Quran text/translation/tafsir sources | **None named** on store or site | Unverified | [S24][S25] |
| Scholarly review | None; site has only user testimonials (including named public figures) | Verified absence of claim | [S25] |
| Institutional | None | Unverified (absence) | - |

**Features (one per line):** track verses/pages/time/hasanat; adaptive daily target; daily goal with named challenge levels ("Break the Egg" 2 min ... "Beast Mode" 30 min); streaks; weekly tracker; reminders; weekly leaderboard; add friends/family (visible to accepted contacts) and nudge them to read; word-by-word verses, translations, tajweed colouring, tafsir, reciter audio per ayah (these last items from the internal notes and a version note; the listing text I could fetch does not enumerate them: **Partially verified**). "Community comments on ayahs" and "global leaderboard": **Unverified** (site says weekly, friends-oriented leaderboard).

**Complaints with evidence** (App Store reviews, small sample, [S26]): sign-in/account creation errors; paid but not unlocked; audio playback crashes and recitations not loading; price too high; Dutch translation errors; transliteration, full-page view, translation-while-playing, streak freeze requested. "Streak praise/community feels un-spiritual": **Unverified** in my sample (streak freeze requests exist; no complaint about praise found).

### 1.5 Learn Quran Tajwid - Yayasan Learn Quran

| Item | Finding | Status | Source |
|---|---|---|---|
| Developer | Yayasan Learn Quran | Verified | [S27] |
| Platforms | iPhone/iPad (iOS 15.6+), Mac (M1), Vision; Android (com.bi.learnquran on APK sites); web: not found | iOS Verified; Android Partially | [S27][S28] |
| UI languages | **9**: English, Arabic, French, Hindi, Indonesian, Persian, Russian, Simplified Chinese, Urdu (Persian, Russian, Urdu added in v6.7.68, Nov 19) | Verified | [S27] |
| Price | Free + IAP. 1-month Pro+ $5.99/$7.99/$9.90; 3-day trial then $6.99/$9.90; 6-month Pro $18.99; 1-year Pro $34.99, Pro+ $30.99; lifetime Pro $48.99, Pro+ $67.00 | Verified | [S27] |
| Rating | 4.7 from 3.1K | Verified | [S27] |
| Ads | Listing says "contains advertising"; vendor FAQ admits third-party ad provider and that inappropriate ads sometimes slip through; 5 of 23 visible reviews complain of ads | Verified | [S27][S29][S30] |
| Age | 4+ | Verified | [S27] |
| Privacy label | Tracking: usage, diagnostics; linked: purchases, contact, identifiers; not linked: user content (audio data), usage, diagnostics | Verified | [S27] |
| Voice | Narrated audio by "sanad-certified hafiz"; user records and compares against reference by ear. **No automatic scoring found.** "Save for a teacher" - Unverified (only record-and-compare confirmed in listing) | Partially | [S27] |
| Scholarly claim | "Checked by prominent Quran scholars who have the Sanad"; voices of "sanad-certified hafiz and award-winning reciter"; subtitle "Scholar-Certified". **No scholar names, institutions, ijazah or certificate found** | **Vendor claim** | [S27][S28] |
| Offline | Reviewers say Pro is not fully offline | Partially (2 reviews) | [S30] |
| Institutional | "Designed for self-study or classroom use; iPad recommended with a teacher". No teacher dashboard/class management found | Partially | [S27] |
| Fiqh | Tajweed rules only; riwaya/qira'at not stated (presumably Hafs; not stated) | Unverified | - |

**Features (one per line):** 23 topics from alphabet to waqf/ibtida and special verses; Theory/Practice/Test per topic; Arabic word narration; transliteration toggle; rule highlighting toggle; record-and-compare; makharij pictures; video for ishmam etc.; Overview Quiz placement test; bookmarks; Quranic example verses. All [S27]. The detailed 23-topic list is in internal notes, consistent with "23 topics" in listing; individual topic names not re-verified.

**Complaints with evidence** ([S30], 23 visible reviews): ads/upgrade prompts (5), price (3), purchase restore failures (2), crashes/video freezing (2), limited offline (2). Paywalled quiz results: reported in reviews seen via search [S29]. Developer FAQ admits font display problems.

## 2. Feature-by-app matrix

Legend: **F** = Fully Supported, **P** = Partially Supported, **N** = Not Supported (no evidence in sources and feature not claimed), **NV** = Not Verified. Judgments come from store listings and vendor text only; I did not run the apps.

| # | Feature | Adnan | Tarteel | Al Quran (GTAF) | Quranly | Learn Quran Tajwid |
|---|---|---|---|---|---|---|
| 1 | Full Quran text | F | F | F | F | P (example verses only) |
| 2 | Multiple mushaf scripts (Madani/Indo-Pak etc.) | N | F (2) | F (5) | NV | NV |
| 3 | Mushaf page view | NV | F | F | NV | N |
| 4 | Colour-coded tajweed text | N | NV | F | P (from notes) | P (rule highlight in lessons) |
| 5 | Translations | N | F | F (170+) | F (from notes; count NV) | N |
| 6 | Tafsir | N | N | F | P (notes only) | N |
| 7 | Word-by-word | N | NV | F | P (notes + version note) | N |
| 8 | Roots/grammar/morphology | N | N | F | N | N |
| 9 | Multiple reciters | P (several since 2024) | F (unlimited listening) | F (80+) | P | N (single narrator) |
| 10 | Verse repeat / loop | F (1-20) | NV | F | P (repeat per notes) | N |
| 11 | Child-voice repeat-after | F | N | N | N | N |
| 12 | Voice search of a verse | N | F | N | N | N |
| 13 | Live ASR mistake detection | N | F (Premium) | N | N | N |
| 14 | Hidden-verse recall mode | N | F | N | N | N |
| 15 | Random-start test mode | N | F | N | N | N |
| 16 | Tajweed error detection (automatic) | N | N (not offered) | N | N | N |
| 17 | Record and compare by ear | N | P (recordings stored; compare flow NV) | N | N | F |
| 18 | Tajweed rules course | N | N | N | N | F |
| 19 | Qaida/alphabet lessons | P (alphabet nasheed) | N | N | N | F |
| 20 | Makharij images/video | N | N | N | N | F |
| 21 | Placement quiz | N | N | N | N | F (results paywalled per reviews) |
| 22 | Daily goals / planner | N | F | F (Khatmah) | F | N |
| 23 | Streaks | N | F | F | F | N |
| 24 | Stars / points / badges | F | NV | F (badges) | F (hasanat) | N |
| 25 | Leaderboard | F (Game Center) | N | N | F (weekly) | N |
| 26 | Friends/family features | N | N | N | F | N |
| 27 | Analytics / heatmap / mistake log | P (per-surah progress) | F | P (activity stats) | F | N |
| 28 | Bookmarks / notes | NV | NV | F | P (notes) | P (bookmark lessons) |
| 29 | Daily ayah / widget | N | NV | NV (notes only) | P (notes only) | N |
| 30 | Adhkar / duas | F | N | N | N | N |
| 31 | Multiple child profiles | F | N | N | N | N |
| 32 | Parent panel | F | N | N | N | N |
| 33 | Teacher/class/school tools | N | N | N | N | P (classroom use suggested only) |
| 34 | Offline | F | N (detection needs internet) | F (vendor) | NV | P |
| 35 | Cross-device sync | NV | F (account) | F | P (account) | NV |
| 36 | Web app | NV | NV | NV | NV | NV |
| 37 | Android app | F (tracker) | P (tracker) | F | NV | P (APK sites) |
| 38 | Free with no ads | P (conflict, see 1.1.2) | P (no ads claim Unverified) | F (vendor) | N (subscription; ads NV) | N (ads present) |
| 39 | Paid tier | N | F | N (IAP unnamed) | F | F |
| 40 | Scholarly review disclosed with named reviewers | N | N | N | N | N (claim, no names) |
| 41 | Madhhab / fiqh position stated | N | N | N | N | N |
| 42 | Accessibility features documented | NV | NV | NV | NV | NV |
| 43 | Parental controls/child-safety statement | P (parent panel only) | N | N | N | N |
| 44 | Arabic UI | F | F | N (5 iOS UI langs, no Arabic listed) | N | F |
| 45 | Urdu UI | N | F | N | N | F |

Note: the Al Quran row 44/45 reflects the iOS list (EN, FR, DE, JA, PL). Android may differ and was not verified. Internal notes said "very wide language coverage incl. Urdu" - that is **content** (translations), not UI.

## 3. Language and voice comparison (feeds deliverable 03)

| App | UI languages (seen) | Content languages | Voice capability | Voice detail | Source |
|---|---|---|---|---|---|
| Adnan | 2: English, Arabic | Arabic Quran only | Playback only | Reciters (Minshawi with/without child, Ayoub, Abdul Basit, Hudhaifi), child voice. No ASR found | [S1] |
| Tarteel | 12: EN, AR, FR, DE, HA, ID, MS, PT, RU, ES, TR, UR | Arabic; translations (count NV) | ASR, word-level, internet required | Detects wrong/skipped/extra words, tashkeel. No tajweed. Recordings used for training (opt-out) | [S8][S11] |
| Al Quran (GTAF) | iOS: 5 (EN, FR, DE, JA, PL) | 60-65+ languages of translation/tafsir; WBW in 15+; audio translation in 10+ | Playback only | 80+ reciters; no ASR | [S16][S18] |
| Quranly | 1: English | Arabic + up to 2 translations (notes; NV) | Playback only | Reciter per ayah; no ASR found | [S24] |
| Learn Quran Tajwid | 9: EN, AR, FR, HI, ID, FA, RU, ZH, UR | n/a (lesson language = UI language) | Narration + user recording | No automatic scoring; self/teacher comparison | [S27] |

Observation for product: no reviewed app combines a large UI-language set with automatic tajweed feedback. A new product should not claim automatic tajweed grading unless it is validated (see weaknesses W3).

## 4. Authenticity and accreditation (feeds deliverable 04)

| App | Quran text basis | Basis category | Tafsir / translation sources | Scholarly claim | Claim category | Fiqh/madhhab | Evidence status |
|---|---|---|---|---|---|---|---|
| Adnan | King Fahd Complex "approved" digital version (store text) | Vendor claim | None | Partner: Maknoon Association; King Khalid Prize 2021; curriculum alignment | Vendor claim (partnership/award stated, not verified with the bodies) | Not stated | Partially verified [S1][S5] |
| Tarteel | Madani and Indo-Pak scripts; text source not named | Unverified | Translations (sources not named) | None found | None | Not stated | Unverified [S8] |
| Al Quran (GTAF) | Not named. Scripts: Madani, Naskh Indopak, Qaloon, Shemerly, Warsh | Unverified | Ibn Kathir, Tabari (Arabic tafsirs, 8 total); translation authors per-edition not examined | None stated | None | Not stated | Unverified for text basis; Verified for tafsir names [S16][S18][S21] |
| Quranly | Not named | Unverified | Not named | None (testimonials only) | None | Not stated | Unverified [S25] |
| Learn Quran Tajwid | Example verses; text source not named | Unverified | n/a | "Checked by scholars with sanad"; "sanad-certified hafiz" | Vendor claim (no names, no certificate) | Not stated; qira'a not stated | Vendor claim only [S27][S28] |

Reference point for authenticity: Tanzil describes its Uthmani text as matching the Medina Mushaf, under a CC BY 3.0 licence requiring attribution [S31]. Using a named source like this, or KFGQPC directly, would put a new app ahead of 4 of 5 competitors on transparency.

## 5. Weaknesses and proposed fixes

| ID | Weakness (app) | Type | Evidence | Proposed fix |
|---|---|---|---|---|
| W1 | No automatic tajweed feedback anywhere (Tarteel, Learn Quran Tajwid, others) | Functional | [S8][S27] | Phase it: ship hifz word-level checking first; treat tajweed scoring as a research track with a documented accuracy target, held-out human-labelled test set and teacher review; label output "guidance", not ruling |
| W2 | Cost barrier (Tarteel $99/yr, LQT multiple tiers/Pro+, Quranly lifetime up to $199.99) | Business | [S8][S24][S27][S14] | Free core with transparent tiers; scholarship/pay-what-you-can path (Tarteel Alim is the precedent [S13]); results never paywalled |
| W3 | Paywalled quiz results (LQT) | UX | [S29] | Always show test results; gate only extras |
| W4 | Ads including inappropriate ads in a learning app used by children (LQT; Adnan Android per tracker) | Child safety | [S29][S30][S2] | No third-party ad SDKs; no behavioural tracking in child profiles; publish SDK list |
| W5 | Recordings used for AI training (Tarteel), opt-out only; under-13 policy not found | Privacy | [S11] | Opt-in training consent, no training on child audio, explicit retention period, COPPA/GDPR-K statement, on-device processing where feasible |
| W6 | Internet required for recitation checking (Tarteel) | Technical | [S8] | On-device or hybrid engine with offline fallback; downloadable packs |
| W7 | False/missed mistakes (Tarteel, small review sample) | Technical | [S14] | Confidence thresholds, show "uncertain" state, allow user dispute, calibrate against labelled data; the arXiv study found 46% of transcript differences were benign, so naive diffing over-flags [S10] |
| W8 | Streak fragility: resets, login-dependent protection, no way to hide (GTAF) | UX/Technical | [S22] | Server-side streaks tied to account, grace days, optional/hideable streaks, restore tool |
| W9 | Last-read/bookmark reliability, search crashes (GTAF) | Technical | [S23] | Reliable last-read persistence, regression tests for search and sync |
| W10 | Quran text source not disclosed by 4 of 5 apps | Religious/trust | [S8][S16][S24][S27] | Use KFGQPC or Tanzil with visible attribution, version number and an error-report channel |
| W11 | Scholarly claims without names (LQT) | Religious/trust | [S27] | Publish named reviewers, their credentials and a review log per content item; separate "human-reviewed" from "endorsed" |
| W12 | No madhhab/qira'at statement anywhere | Religious | all | State riwaya (e.g. Hafs), and a neutral approach to fiqh differences; cite tafsir authorship; avoid issuing rulings |
| W13 | Few UI languages in kid/habit apps (Adnan 2, Quranly 1) | Reach | [S1][S24] | Localise at least Arabic, English, Urdu, French, Indonesian, Turkish from launch |
| W14 | Adnan: unknown ad status, large download (358 MB iOS), last iOS update Aug 2024 | Technical | [S1] | On-demand content packs; maintained release cadence |
| W15 | No teacher/school/class tools in any app | Institutional | none found | Teacher dashboard, class codes, assignment, progress reports with parental consent |
| W16 | Accessibility not documented by any vendor | UX | none | Design to WCAG 2.2 AA, dynamic type, screen-reader labels for Arabic text, test and publish a statement |
| W17 | Web apps not found for any of the five | Platform | none | Our spec requires web; opportunity for parity |
| W18 | Quranly: sign-in/payment unlock errors, Dutch translation errors | Technical | [S26] | Restore-purchase flow tested, translation QA with source attribution |
| W19 | LQT: crashes/video freeze, restore failures, partial offline | Technical | [S30] | Offline lesson packs, robust purchase restore |

## 6. Corrections to the internal notes

Files: "Quran Learning Apps — Features & UI Research (text-only original).pdf" (N2) and "Quran and Arabic Learning Apps — Product Vision and Feature Specification.pdf" (N1).

1. **Adnan "Free, no ads" (N2, N1)**: store label says no data collected, but AppGoblin lists the Android build as ad-supported with Google/Facebook SDKs [S2]. Not resolved; downgrade to Unverified.
2. **Adnan iOS rating (N2: 4.0, 13.8K)**: US App Store today shows 4.3 from 3.1K [S1]; other trackers show 4.1/16K (MWM) and 4.3/2.7K (AppsHunter) [S4]. The 13.8K figure may be from a different storefront or date; cite the storefront.
3. **Adnan Android figures (N2: 9.9M+, 4.4, 57.5K)**: a current tracker shows 11.6M+, 4.57, 59K [S2]. All are third-party; note date.
4. **Adnan "few reciter choices" (N2, N1)**: out of date. Multiple reciters were added in Feb-May 2024 (v10.1-10.3) [S1].
5. **Adnan "recitation by Al-Minshawi plus a child's voice"**: the release notes show Minshawi with and without a child, and several other reciters [S1]. Reword.
6. **Adnan "photo bugs", "alphabet lacks letter forms", "mini-games requested"**: Unverified in my sources. Leaderboard bugs: verified via release note [S1].
7. **Adnan last Android update Aug 2024**: matches [S1][S2], but one AppFollow snippet suggests a 7 Sep 2025 update [S4]; unresolved.
8. **Tarteel "does not check tajweed"**: supported, but the tajweed-not-included wording appears in a search summary of the listing, not in the listing text I fetched directly [S8][S9]. Partially verified. Note also the "roadmap" wording is unconfirmed.
9. **Tarteel "no ads"**: Unverified; not found stated.
10. **Tarteel privacy**: N2 omits that recitations are used as AI training data (with opt-out) [S11]. Add.
11. **Tarteel languages "12"**: verified (EN + 11).
12. **Tarteel Premium "$12.99/$99; newer tier $19.99/$239.99"**: confirmed [S8]. Add free trial mention.
13. **Tarteel "15M+ users"**: vendor claim only.
14. **Al Quran "random logouts that reset streaks"**: only partially supported: streak resets and login-dependent protection are documented [S22], but no evidence logouts cause the resets.
15. **Al Quran "free, no ads"**: vendor claim; iOS also lists IAP products from $4.99 to $999.99 [S16]. Add.
16. **Al Quran "8M-13M users"**: gtaf.org itself says 7.5M+ [S17]. Treat as range of vendor claims.
17. **Al Quran "170+ ... 60+ languages"**: Android listing now says 175+ and 65+ [S18]; iOS says 170+ and 60+ [S16].
18. **Al Quran "very wide language coverage incl. Urdu"**: this is translation content; iOS UI languages are only 5, without Arabic or Urdu [S16].
19. **Al Quran "fully offline", "slow audio downloads", "grouped tafsir"**: offline is a vendor claim; the other two Unverified.
20. **Quranly "global leaderboard", "community comments on ayahs"**: site describes a weekly leaderboard and friend/family features [S25]; comments not found.
21. **Quranly price "$29.99/yr or lifetime"**: lifetime SKUs are $79.99 and $199.99 [S24]. Add.
22. **Quranly "Niche" scale**: site claims "1m+ people" (vendor) [S25]; ratings 1.7K US.
23. **Quranly "streak praise/community feels un-spiritual"**: not found in my review sample [S26]. Unverified.
24. **LQT UI languages**: N2 text lists 6 (EN, AR, FR, HI, ID, ZH); the table in N2/N1 says 9. Verified 9, with Persian, Russian, Urdu added in v6.7.68 [S27]. Fix the text.
25. **LQT price "Pro ≈$31-35/yr or lifetime ... $35-63 lifetime"**: listing shows lifetime $48.99 (Pro) and $67.00 (Pro+); 1-year $30.99-$34.99; monthly $5.99-$9.90 [S27].
26. **LQT ads**: N2 does not mention that the app contains advertising [S27][S29][S30]. Add, and fix N1/N2 matrix where "free with no ads" is only for Adnan and Greentech.
27. **LQT "scholar-checked"/"sanad-certified"**: present as a vendor claim (no names, certificate or institution found), not as accreditation [S27]. N1 wording "sanad-holding scholars" should be attributed to the developer.
28. **LQT "since 2013"**: Unverified.
29. **LQT "save for a teacher"**: Unverified; record-and-compare is confirmed.
30. **N1 "Only Learn Quran Tajwid (sanad-certified scholars) and Adnan (King Fahd Complex mushaf text) show anything concrete"**: both are vendor claims. Say so.

## 7. Brief gap context (other apps)

- **Quran.com**: announced reading goals and streaks on 15 May 2023 (time, pages, or verse range; daily reset by local timezone; no grace period stated on that page) [S32]. Platform scope not stated. It is the nearest peer to GTAF/Quranly on habit features and is open-platform in nature, but I did not verify its text/tafsir sources in this pass.
- **Muslim Pro, Al-Quran Kareem-type apps**: not researched in this pass. Marked Not Verified; do not cite from this document.

## 8. References (all seen 2026-12-09)

- [S1] Adnan, App Store US: https://apps.apple.com/us/app/id565905501
- [S2] AppGoblin, Adnan (Android tracker): https://appgoblin.info/apps/com.tagmedia.adnan
- [S3] Earlier tracker figures cited in internal notes (MWM/AppGoblin): https://mwm.ai/apps/-/565905501
- [S4] AppFollow / AppsHunter Adnan pages (via search snippet): https://apps.appfollow.io/ios/dnn-m-lm-lqrn/565905501?country=us , https://appshunter.io/ios/app/id565905501
- [S5] Adnan store text re KFGQPC/Maknoon (via search of the listing): https://apps.apple.com/app/id565905501 ; also https://old.islamhouse.com/438582/en/en/apps/Adnan_the_Teacher_of_Quran_For_iPhon
- [S6] Adnan review themes (search summary of store/aggregator pages): https://justuseapp.com/en/app/565905501/عدنان-معلم-القرآن/reviews
- [S7] JustUseApp (FR) Adnan reviews: https://justuseapp.com/fr/app/565905501/عدنان-معلم-القرآن/reviews
- [S8] Tarteel, App Store US: https://apps.apple.com/us/app/tarteel-%D8%AA%D8%B1%D8%AA%D9%8A%D9%84-ai-quran/id1391009396
- [S9] Search summaries of Tarteel listings/third-party comparisons: https://apps.apple.com/sa/app/id1391009396 , https://similarweb.com/app/google/com.quran.labs.androidquran/vs/com.mmmoussa.iqra
- [S10] arXiv 2509.00094, "Automatic Pronunciation Error Detection and Correction of the Holy Quran's Learners Using Deep Learning": https://arxiv.org/pdf/2509.00094 (read via search summary only). Also arXiv 2609.12085 (v2 6 Dec 2026), https://arxiv.org/abs/2609.12085, does not name Tarteel; used only for the 46%-benign-differences finding in W7 and not as proof about any specific product.
- [S11] Tarteel privacy summary: https://support.tarteel.ai/en/articles/12414462-understanding-our-privacy-policy ; opt-out article (not fetched, snippet only): https://support.tarteel.ai/en/articles/12414504-how-to-opt-out-of-ai-training
- [S12] Full policy https://www.tarteel.ai/privacy returned only a title; not read.
- [S13] Tarteel Alim: https://support.tarteel.ai/en/articles/12414425-what-s-tarteel-alim , https://tarteel.ai/blog/tarteel-alim-program/
- [S14] Tarteel complaints: https://www.complaintsboard.com/tarteel-b148436 , https://justuseapp.com/en/app/1391009396/tarteel-recite-al-quran/reviews
- [S15] Hifz AI: Tarteel Quran (unrelated developer): https://apps.apple.com/app/id6748984824
- [S16] Al Quran (Tafsir & by Word), App Store US: https://apps.apple.com/us/app/-/id1437038111
- [S17] GTAF home: https://gtaf.org
- [S18] APKMirror (Android v1.35.1, Jan 18 2026): https://www.apkmirror.com/apk/greentech-apps-foundation/al-quran-tafsir-by-word/
- [S19] Microsoft Store listing (title only): https://apps.microsoft.com/detail/9p1zd3k91xqt
- [S20] GTAF privacy policy (via search summary): https://gtaf.org/privacy-policy/
- [S21] Greentech GitHub repo (older Android code): https://www.github.com/GreentechApps/Al-Quran
- [S22] GTAF feedback/support re streaks: https://feedback.gtaf.org/quran/p/streak-resets-even-after-reading-quran , https://feedback.gtaf.org/quran/p/streak-not-working-properly-losing-days , https://gtaf.org/support/quran/ , https://feedback.gtaf.org/board/p/option-to-hide-streak
- [S23] JustUseApp Al Quran reviews: https://justuseapp.com/en/app/1437038111/al-quran-tafsir-by-word/reviews
- [S24] Quranly, App Store US: https://apps.apple.com/us/app/quranly/id1559233786
- [S25] Quranly site: https://quranly.app
- [S26] Quranly review sample (search summary of regional listings): https://apps.apple.com/cz/app/quranly/id1559233786
- [S27] Learn Quran Tajwid, App Store US: https://apps.apple.com/us/app/learn-quran-tajwid/id960134803
- [S28] APK listing (via search summary; page itself returned 410): https://apkcombo.com/learn-quran-tajwid/com.bi.learnquran/
- [S29] LQT FAQ re ads (via search summary): https://tajwid.learn-quran.co/faq/ (page fetch returned only a nav link)
- [S30] JustUseApp LQT reviews (23 visible): https://justuseapp.com/en/app/960134803/learn-quran-tajwid/reviews
- [S31] Tanzil documentation: https://tanzil.net/docs/tanzil_project
- [S32] Quran.com streaks: https://quran.com/product-updates/quran-reading-streaks

Claims relying on "via search summary" are weaker than direct fetches and should be re-checked by a human with a browser before being quoted externally. Not accessed at all: Google Play pages, tarteel.ai, learn-quran.co, full Tarteel/Quranly/LQT privacy policies.
