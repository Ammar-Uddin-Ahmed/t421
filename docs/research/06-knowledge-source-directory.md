# 06 - Authenticated knowledge source directory

Research date: 2026-12-09. Status key: Verified = primary page read; Partially verified = search excerpt or secondary source; Unverified = not checked. This was a bounded pass. Licensing for commercial redistribution is flagged per row; confirm in writing before shipping.

| Source | Provider | Content | Licence / commercial terms | API / bulk | Authenticity basis and caveats | Status |
|---|---|---|---|---|---|---|
| Tanzil Quran text | Tanzil Project | Uthmani/simple Quran text | CC BY 3.0 per Tanzil page: verbatim only ("changing it is not allowed"); credit Tanzil and link tanzil.net; keep copyright notice. Commercial use not explicitly stated or forbidden | Bulk downloads | Community-verified text, not the Madinah Mushaf itself. Translations carry separate licences (not read) | Verified (text page). Translations Unverified |
| Quran Foundation Content API (Quran.com) | Quran Foundation | Text, translations, tafsir, audio, search | Developer terms (dated 2026-11-19): non-exclusive, revocable, non-sublicensable licence; commercial apps (paid, subscriptions, ads, donations, freemium) allowed if QF content appears only in the end-user app and raw data/audio is not resold, sublicensed or redistributed (e.g. via our own API or dataset). Connected Apps review for commercial/AI cases | OAuth2 client required; no bulk redistribution | Terms read only via search excerpt; full text and attribution/caching rules not read. Dependency and revocation risk | Partially verified |
| QUL (Quranic Universal Library) | Tarteel / Quran Foundation ecosystem | Downloadable Quran datasets: text, translations, tafsir, fonts, audio data | Per-resource licence; FAQ says commercial use permitted but each resource must be checked; some require attribution. Code repo MIT (does not cover data) | Download, no API | Third-party translations keep their publisher terms (e.g. QuranEnc: no modification, attribution, keep updated) | Partially verified |
| King Fahd Complex / Madinah Mushaf | KFQPC | Official printed mushaf, fonts | Not checked | Not checked | Strongest authenticity basis; licence for app use unknown | Unverified |
| Quranic Arabic Corpus | Kais Dukes, maintained by quran.com | Morphology, syntax, word-by-word | GPL v3, copyright Kais Dukes 2009-2017. Copyleft: modified distributions must be GPL with source. Legal review needed before embedding in proprietary app | Downloads | Academic linguistic annotation | Verified (licence page) |
| Sunnah.com | Sunnah.com team | Major hadith collections, grading as attributed | llms.txt says intended for research, personal study, citation; programmatic users directed to API. No explicit commercial licence found; access appears by request | API by request form | Gradings are those of cited scholars; check per collection. Contact needed for written commercial permission (do not assume) | Partially verified |
| Third-party hadith JSON/API repos (several GitHub projects) | Individuals | Scraped hadith data | Not checked; likely inherit upstream rights | - | Do not use without provenance | Unverified |
| Dorar.net hadith grading | Dorar | Hadith takhrij and grading | Not checked | Not checked | - | Unverified |
| Tafsir (Ibn Kathir, Jalalayn, Tabari, Qurtubi, Saadi, Maududi) | Various; distributed via QUL and Quran.com | Classical and modern tafsir | Underlying works are old, but specific digital editions and translations may be copyrighted (e.g. Maududi translation). Not checked per edition | Via QF API/QUL | Verify edition and translator per item | Unverified |
| Shia sources: al-islam.org, Sistani.org, Al-Khoei, ThaqalaynAPI (Al-Kafi etc.) | Various | Shi'i hadith, fiqh, rulings | Not checked | Not checked | Search returned no pages from these; no verified licences or APIs | Unverified |
| Seerah, Khulafa, fiqh references, comparative religion sources | - | - | Not researched | - | - | Unverified |
| Arabic ASR / TTS / tashkeel models, dialect corpora | - | - | Not researched. Tarteel has no found public API; an open-source recitation-error engine "tilawa" (MIT code, CC BY 4.0 weights) is a single self-reported post | - | Verify the repo before reliance | Unverified |

## Gaps

- Commercial terms not confirmed for: Sunnah.com, KFQPC mushaf, Dorar, every tafsir edition, translations, Shia sources. Need written confirmation.
- Not researched this pass: seerah/khulafa, fiqh references, comparative religion, ASR/TTS/tashkeel, dialect corpora.
- Ja'fari sources are unverified in both licence and API terms.
- The Quran Foundation terms are a revocable licence and bar redistribution of raw data, so offline bundles or schools exporting data need QUL per-resource licences instead.
- Tanzil's "no alteration" rule constrains any text normalisation or diacritic stripping.

## References (seen 2026-12-09)

- https://tanzil.net/docs/text_license
- https://corpus.quran.com/license.jsp
- https://api-docs.quran.foundation/legal/developer-terms/ ; https://api-docs.quran.foundation/docs/connected-apps/
- https://qul.tarteel.ai/faq ; https://qul.tarteel.ai/resources
- https://sunnah.com/llms.txt ; https://sunnah.com/about
- https://quranenc.com/ta/browse/afar_hamza
- https://apps.apple.com/us/app/tarteel-%D8%AA%D8%B1%D8%AA%D9%8A%D9%84-ai-quran/id1391009396

## Second-pass update (2026-12-09). Supersedes earlier rows where they differ.

| Source | Finding | Status |
|---|---|---|
| Quran Foundation Content API terms | Primary page fetched (https://api-docs.quran.foundation/legal/developer-terms/, 2026-12-09). Free; non-exclusive, revocable, non-sublicensable. Commercial apps allowed (paid, subscriptions, ads, donations, freemium) if QF content appears only inside the end-user app; serving from our own backend to our app is not redistribution. Barred: selling, sublicensing, redistributing content or raw data, including public repos, downloadable data files, asset packages; printed books need separate rights-holder permission. Attribution required (reciter too for audio). Caching: default max 1 week; offline copy only via Content Sync with sync at least every 7 days. No training, fine-tuning or evaluating ML models on QF content or user data, no exceptions; in-app RAG treated differently but retained content and reconstructable embeddings remain restricted. Termination on 30 days notice or immediately for breach; delete content afterwards. Consequence: do not use QF content to build an Islamic LLM or eval set; offline/school bundles need Content Sync or other licensed text | Verified |
| KFGQPC (Madinah mushaf) | Search excerpts only: its copyright page reportedly covers digital use on websites and software, conditions not captured; site content is Saudi-copyrighted; 2009 font licence allows use under conditions. Fetches of dm.qurancomplex.gov.sa/en/?p=138 redirected to qurancomplex.gov.sa/en/?p=138 which returned 404. Licence for app use unknown; seek written permission | Unverified |
| Sunnah.com | https://sunnah.com/about returned HTTP 403 to fetch. Earlier llms.txt excerpt (research, study, citation; use API, not scraping) stands. No commercial licence confirmed | Partially verified |
| Dorar.net | Fetch returned HTTP 403. No API, terms or licence confirmed | Unverified |
| al-islam.org | Terms fetch failed (ECONNRESET); no reuse policy found | Unverified |
| Sistani.org | Office runs a Board of Istifta taking written questions (https://www.sistani.org/english/send-question/); no official AI chatbot or API found. Third-party "Sistani QA" app says its content comes from sistani.org (https://apps.apple.com/bm/app/sistani-qa/id1552606194); its permission status unknown | Partially verified |
| Al-Khoei | Nothing found | Unverified |
| ThaqalaynAPI / thaqalayn.net | Community REST+GraphQL API scraping thaqalayn.net (Al-Kafi and other Shia collections; app lists 32,000+ hadith), V2 endpoints, Swagger thaqalayn-api.net/api-docs (https://github.com/MohammedArab1/ThaqalaynAPI via search). No licence found; github.com/ThaqalaynAPI returned 404. Translations and site edits may carry their own rights | Partially verified |
| MADAR dialect corpus | Download terms: internal research and evaluation only, no sublicensing or redistribution (https://camel.abudhabi.nyu.edu/madar-parallel-corpus, search excerpt). 25 city dialects, travel domain. Not commercially usable | Partially verified |
| Arabic ASR/TTS/tashkeel | Whisper appears as a fine-tuning base; CATT and Shakkala are diacritization tools; Habibi is a dialectal Arabic TTS with open checkpoints claimed; QCRI TTS paper https://arxiv.org/html/2603.01622. No licence confirmed for any; some Arabic ASR checkpoints are described as under a commercial licence | Unverified (licences) |
| Seerah, Khulafa, fiqh references, comparative religion | Still not researched; no sources checked | Unverified |

Remaining gaps: KFGQPC licence, Sunnah.com and Dorar terms (403), al-islam.org terms, all tafsir edition licences, seerah/fiqh/comparative-religion, ASR/TTS licences.

## Third-pass update (2026-12-09). Supersedes earlier rows where they differ.

| Item | Finding | Status |
|---|---|---|
| Whisper | Code and weights MIT (https://github.com/openai/whisper) | Verified |
| CATT (Arabic tashkeel) | Repo code Apache-2.0, moved from CC-BY-NC; pretrained checkpoint licence not stated on the page (https://github.com/abjadai/catt). Check v2 release notes | Partially verified |
| Shakkala | MIT, credit "Shakkala" as base model (https://github.com/Barqawiz/Shakkala). Model weights/training data terms not stated | Partially verified |
| Habibi-TTS | Code MIT. Unified, SAU and UAE models CC-BY-NC-SA-4.0 (non-commercial) and bound by SADA/Mixat dataset terms; ALG, EGY, IRQ, MAR, MSA models Apache 2.0 (https://github.com/SWivid/Habibi-TTS). Underlying training-data terms for the Apache models not checked | Verified (README) |
| Sunnah.com API | Official repo https://github.com/sunnah-com/api points to docs at https://sunnah.stoplight.io/docs/api/; no licence, access or commercial terms on the page. Search excerpt says reproducing individual hadith for teaching/presentation is permitted (sunnah.com/about, via search). Commercial terms still unknown | Partially verified |
| Dorar.net | Official JSON service for site/forum owners to display hadith-encyclopedia search results (https://dorar.net/article/389, via search, not fetched); licensing terms not seen. Third-party wrappers (MIT code) do not license the content | Partially verified |
| Seerah (Ibn Hisham/Ibn Ishaq translations, Al-Raheeq al-Makhtum), Khulafa and history sources, fiqh references by madhhab, comparative-religion sources, kids' content with clear licences | Searched once; nothing found on any. Not verified. Do not assume public-domain status for modern translations; check each edition | Unverified |
