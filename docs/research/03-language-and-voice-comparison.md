# 03 - Language and voice capability comparison (merged, draft v1, 2026-12-09)

Structure: 2 web apps and 2 mobile apps (Quran learning, Arabic learning) on one shared platform. This document merges the language and voice sections of files 02a (Quran reference apps), 02b (Arabic reference apps), the speech-technology options in 02b s6, the owner's language decisions, and what our own build supports today (files 19 and 33). Evidence statuses are those of the source files; none was upgraded. Apps were not run; evidence is store listings, vendor pages, trackers and papers.

## 1. Owner decisions on languages (plan 20, decision 3)
English and Arabic first; then **Urdu**, then **Indonesian and Turkish**; other languages (Hindi, Bengali, Malay, French, Persian and others named in the brief) only on **demand data**, which does not exist yet. Right-to-left and left-to-right layouts must both work.

## 2. Our own build today (files 19, 33)

| Capability | Status | Evidence |
|---|---|---|
| UI languages | **2**: English, Arabic (full RTL), on web (`config/lisan.php` locales) and mobile (`src/i18n/locales.ts`) | file 19 s8 |
| Urdu | Registered but **disabled**; needs a Nastaliq font decision before it can be enabled | `locales.ts` comment; plan 20 decision 3 |
| Indonesian, Turkish, others | Not present | file 19 s8 |
| Arabic dialects in content | `dialects` table plus `phrase_variants`; phrase content is demo-seeded | file 19 s8; seeders |
| Speech-to-text, text-to-speech, pronunciation scoring | Shell only; `voice_scoring` flag off; Speak tab is listen-and-read | file 19 s4 |
| Voice commands, offline packs | Flags exist (`voice_commands`, `offline_packs`), off | `mobile/src/lib/features.ts` |
| Quran text | Arabic verbatim (Tanzil), attribution; no translations | `config/quran.php` |

## 3. Quran reference apps: language and voice (from 02a s3)

| App | UI languages (seen) | Content languages | Voice capability | Status note |
|---|---|---|---|---|
| Adnan the Quran Teacher | 2: English, Arabic | Arabic Quran only | Playback only: several reciters and a child voice; no speech recognition found | Verified (iOS listing) |
| Tarteel AI | 12 | Arabic plus translations (count not verified) | Live recitation checking at word level (wrong, skipped, extra words, tashkeel); needs internet; no tajweed scoring; recordings used for AI training, opt-out exists | Partially verified |
| Al Quran (Greentech) | iOS: 5 (EN, FR, DE, JA, PL); Android may differ (not verified) | 60-65+ languages of translation and tafsir (vendor); word-by-word in 15+ | Playback of 80+ reciters; no speech recognition | Verified for the iOS list; Partially for content counts |
| Quranly | 1: English | Arabic plus up to 2 translations (not verified) | Playback only | Partially verified |
| Learn Quran Tajwid | 9 (EN, AR, FR, HI, ID, FA, RU, ZH, UR) | Lesson language follows the UI language | Narration plus user recording; **no automatic scoring**; compare by ear or send to a teacher | Verified (listing) |

Observation (02a): no reviewed app combines a large UI-language set with automatic tajweed feedback. Do not claim automatic tajweed grading until validated.

## 4. Arabic reference apps: language and voice (from 02b s5 and s2)

| App | Arabic varieties taught | UI languages | Speech check | Open conversation | Notes |
|---|---|---|---|---|---|
| Arabius | Saudi only | English | Not verified | Live human sessions (paid, on its site) | Free in the store |
| Duolingo | MSA ("less formal spoken MSA" per its blog) | 33 | Not verified | None for Arabic found | |
| Mondly | MSA (unconfirmed) | 31 (from notes, unverified) | Yes, gated, complaints of finicky behaviour | Not verified | |
| Kaleela | MSA plus 5 dialects incl. Saudi | The "10" is **course languages**, not UI localisation | Not on the listing or website | None | Collects data |
| Pimsleur | Levantine, Egyptian, MSA | 3 | Voice Coach | Roleplay transcripts only | Prices unconfirmed |
| Yallah Speak | 10 varieties | 8-9 | Word-level feedback | AI roleplay and debate | Solo developer; collects learner audio linked to identity |
| Tahki | 7 | 4 | Scoring | None | Harakat lessons |
| Lahja (Zayd) | 11 dialects | English | Say it, Echo | None | Not the same app as Tahki |

Gap for our Arabic app (02b): no competitor offers many accents with human-reviewed accent labels, speech feedback validated per accent, school or embassy controls and child-safe voice handling together. "Speak Saudi" was not found; Arabius is the closest.

## 5. Speech technology options (from 02b s6; statuses as there)

| Option | Arabic coverage | Children's speech | Pricing signal | Status |
|---|---|---|---|---|
| Azure Speech | STT: 18 Arabic locales incl. ar-SA; neural TTS for 16 locales | Not stated | STT list price sourced in file 15; pronunciation assessment for Arabic **Unverified** | Verified (tables); assessment Unverified |
| Google Cloud | STT lists ar-SA, ar-EG (Preview); TTS: one MSA code (ar-XA) | Not stated | Pricing pages never rendered (Unverified) | Partially verified |
| ElevenLabs | Claims MSA and several dialects (vendor only) | Not stated | See file 15 | Partially verified; dialect claims vendor-only |
| OpenAI transcription | Arabic listed; no dialect statement | Not stated | See file 15 | Partially verified |
| Whisper (open weights, MIT) | One zero-shot study: about 15.8% WER on MSA versus about 57.5% on dialects; **no Saudi or Najdi set in that study** | Struggles on child speech (Arabic Little STT) | Self-host compute | Partially verified |
| HUMAIN Voice (Saudi) | Claims Najdi and Hijazi; open-weight release described inconsistently | Not stated | Not stated | Partially verified; no independent benchmarks seen |
| Children's Arabic speech data | Largest found: about 288 children (Arabic Little STT, Levantine); others small | | | Verified (papers) |
| Diacritisation | Shakkala (MIT; credit to Shakkala as base model), CATT (code Apache-2.0; checkpoint licence not stated); no LLM tashkeel benchmark found | n/a | | Partially verified |

Implications (inference, not verified fact): route per accent with confidence thresholds and a retry path; validate on our own recorded test set per accent before launch; do not trust one engine for all dialects; for **young children, no automated pronunciation or recitation scoring until validated** (owner rule); machine-vowelled text only after human approval; learner audio retention and region handling are differentiators for schools and embassies (file 13).

## 6. Requirements for our platform (brief section 5.7) with current gap

| Requirement | Target | Today | Where planned |
|---|---|---|---|
| Multilingual UI | EN, AR, UR, then ID and TR; others by demand | EN, AR only | Phase 1 framework, later per language |
| Multilingual content | Per language, with licensed translations | None; Quran Arabic only | Phase 3 (licences in writing first) |
| Voice conversations | Source-grounded, child-safe | Shell, no AI backend | Phase 6 |
| STT and TTS | Per accent, per market, region-aware | None | Phase 4 |
| Real-time translation | Labelled as AI translation, never replacing the original | None | Not scheduled |
| Arabic pronunciation correction | Per accent, validated | None; flag off | Phase 4 |
| Quran recitation analysis | Staged; no scoring for young children until validated | None | Phase 3 |
| RTL and LTR | Both | Arabic RTL and English LTR built | Ongoing |
| Accessibility for visually impaired | Screen reader labels, audio-first | Accessibility pass listed as open in design notes | Phase 1 gate |
| Offline and low bandwidth | Packs with licence limits | Flag only | file 23 design; Phase 3 and 4 |
| Original Arabic vs translation vs AI text distinguished | Always visible | Quran text verbatim with attribution; AI labelling exists only in a shell | Gate in files 10 and 13 |

## 7. Licensing constraints that touch language
Quran Foundation terms bar redistributing its content and training or evaluating models on it; offline caching is limited (file 26). Per-edition translation licences are mostly unverified (file 27 candidates). Tanzil text is verbatim only with attribution. So **multilingual Quran content is a licensing task before it is an engineering task**.

## 8. Not verified here
Android figures; how any competitor's speech check performs in use; Arabic child-speech accuracy of any vendor; Azure Arabic pronunciation assessment; demand data for any language beyond the owner's order.

References: see the lists in 02a, 02b, 06, 13, 15, 26 and the bibliography (file 18).
