# 06 - Authenticated knowledge source directory

Research date: 2026-12-09 (initial, second and third passes consolidated). Status key: Verified = primary page read; Partially verified = search excerpt or secondary source; Unverified = not checked. Bounded passes. Licensing for commercial redistribution is flagged per row; confirm in writing before shipping. Where passes disagreed, the most recent finding is kept.

| Source | Provider | Content | Licence / commercial terms | API / bulk | Authenticity basis and caveats | Status |
|---|---|---|---|---|---|---|
| Tanzil Quran text | Tanzil Project | Uthmani/simple Quran text | CC BY 3.0 per Tanzil page: verbatim only ("changing it is not allowed"); credit Tanzil and link tanzil.net; keep copyright notice. Commercial use not explicitly stated or forbidden | Bulk downloads | Community-verified text, not the Madinah Mushaf itself. Translations carry separate licences (not read) | Verified (text page). Translations Unverified |
| Quran Foundation Content API (Quran.com) | Quran Foundation | Text, translations, tafsir, audio, search | Developer terms (page header says 'Last updated: 2026-11-20' per files 26 and 32, superseding the earlier '2026-11-19'; primary page fetched 2026-12-09, status Verified (quoted excerpts; full page to be re-read), https://api-docs.quran.foundation/legal/developer-terms/). Free; non-exclusive, revocable, non-sublicensable. Commercial apps allowed (paid, subscriptions, ads, donations, freemium) if QF content appears only inside the end-user app; serving from our own backend to our app is not redistribution. Barred: selling, sublicensing, redistributing content or raw data, including public repos, downloadable data files, asset packages; printed books need separate rights-holder permission. Attribution required (reciter too for audio). Caching: default max 1 week; offline copy only via Content Sync with sync at least every 7 days. No training, fine-tuning or evaluating ML models on QF content or user data, no exceptions; in-app RAG treated differently but retained content and reconstructable embeddings remain restricted. Termination on 30 days notice or immediately for breach; delete content afterwards. Connected Apps review for commercial/AI cases. Consequence: do not use QF content to build an Islamic LLM or eval set; offline/school bundles need Content Sync or other licensed text | OAuth2 client required; no bulk redistribution | Dependency and revocation risk. (Superseded: first pass read the terms via search excerpt only; second pass read the primary page.) | Verified |
| QUL (Quranic Universal Library) | Tarteel / Quran Foundation ecosystem | Downloadable Quran datasets: text, translations, tafsir, fonts, audio data | Per-resource licence; FAQ says commercial use permitted but each resource must be checked; some require attribution. Code repo MIT (does not cover data) | Download, no API | Third-party translations keep their publisher terms (e.g. QuranEnc: no modification, attribution, keep updated) | Partially verified |
| King Fahd Complex / Madinah Mushaf (KFGQPC) | KFGQPC | Official printed mushaf, fonts | Search excerpts only: its copyright page reportedly covers digital use on websites and software, conditions not captured; site content is Saudi-copyrighted; 2009 font licence allows use under conditions. Fetches of dm.qurancomplex.gov.sa/en/?p=138 redirected to qurancomplex.gov.sa/en/?p=138, which returned 404. Licence for app use unknown; seek written permission | Not checked | Strongest authenticity basis | Unverified |
| Quranic Arabic Corpus | Kais Dukes, maintained by quran.com | Morphology, syntax, word-by-word | GPL v3, copyright Kais Dukes 2009-2017. Copyleft: modified distributions must be GPL with source. Legal review needed before embedding in proprietary app | Downloads | Academic linguistic annotation | Verified (licence page) |
| Sunnah.com (site and API) | Sunnah.com team | Major hadith collections, grading as attributed | llms.txt says intended for research, personal study, citation; programmatic users directed to API (use API, not scraping). https://sunnah.com/about returned HTTP 403 to fetch; a search excerpt says reproducing individual hadith for teaching/presentation is permitted. Official repo https://github.com/sunnah-com/api points to docs at https://sunnah.stoplight.io/docs/api/, which show no licence, access or commercial terms. No commercial licence confirmed; commercial terms unknown | API by request form | Gradings are those of cited scholars; check per collection. Contact needed for written commercial permission (do not assume) | Partially verified |
| Third-party hadith JSON/API repos (several GitHub projects) | Individuals | Scraped hadith data | Not checked; likely inherit upstream rights | - | Do not use without provenance | Unverified |
| Dorar.net hadith grading | Dorar | Hadith takhrij and grading | Fetch returned HTTP 403. Official JSON service for site/forum owners to display hadith-encyclopedia search results (https://dorar.net/article/389, via search, not fetched); licensing terms not seen. Third-party wrappers (MIT code) do not license the content | JSON service for site owners (per search) | - | Partially verified (upgraded from Unverified in third pass) |
| Tafsir (Ibn Kathir, Jalalayn, Tabari, Qurtubi, Saadi, Maududi) | Various; distributed via QUL and Quran.com | Classical and modern tafsir | Underlying works are old, but specific digital editions and translations may be copyrighted (e.g. Maududi translation). Not checked per edition | Via QF API/QUL | Verify edition and translator per item | Unverified |
| Sistani.org | Office of Ayatollah Sistani | Shi'i rulings | Office runs a Board of Istifta taking written questions (https://www.sistani.org/english/send-question/); no official AI chatbot or API found. Third-party "Sistani QA" app says its content comes from sistani.org (https://apps.apple.com/bm/app/sistani-qa/id1552606194); its permission status unknown | None found | - | Partially verified |
| ThaqalaynAPI / thaqalayn.net | Community | Al-Kafi and other Shia collections; app lists 32,000+ hadith | Community REST+GraphQL API scraping thaqalayn.net, V2 endpoints, Swagger thaqalayn-api.net/api-docs (https://github.com/MohammedArab1/ThaqalaynAPI via search). No licence found; github.com/ThaqalaynAPI returned 404. Translations and site edits may carry their own rights | REST + GraphQL | - | Partially verified |
| al-islam.org | Various | Shi'i hadith, fiqh | Terms fetch failed (ECONNRESET); no reuse policy found | Not checked | - | Unverified |
| Al-Khoei | Various | Shi'i rulings | Nothing found | - | - | Unverified |
| MADAR dialect corpus | NYU Abu Dhabi (CAMeL) | 25 city dialects, travel domain | Download terms: internal research and evaluation only, no sublicensing or redistribution (https://camel.abudhabi.nyu.edu/madar-parallel-corpus, search excerpt). Not commercially usable | Download | - | Partially verified |
| Whisper (ASR) | OpenAI | Speech recognition; fine-tuning base | Code and weights MIT (https://github.com/openai/whisper) | Self-host | - | Verified |
| CATT (Arabic tashkeel) | Abjad AI | Diacritization | Repo code Apache-2.0, moved from CC-BY-NC; pretrained checkpoint licence not stated on the page (https://github.com/abjadai/catt). Check v2 release notes | Self-host | - | Partially verified |
| Shakkala (tashkeel) | Barqawiz | Diacritization | MIT, credit "Shakkala" as base model (https://github.com/Barqawiz/Shakkala). Model weights/training data terms not stated | Self-host | - | Partially verified |
| Habibi-TTS | SWivid | Dialectal Arabic TTS | Code MIT. Unified, SAU and UAE models CC-BY-NC-SA-4.0 (non-commercial) and bound by SADA/Mixat dataset terms; ALG, EGY, IRQ, MAR, MSA models Apache 2.0 (https://github.com/SWivid/Habibi-TTS). Underlying training-data terms for the Apache models not checked | Open checkpoints | - | Verified (README) |
| Other Arabic ASR/TTS/tashkeel | Various | QCRI TTS paper https://arxiv.org/html/2603.01622; open-source recitation-error engine "tilawa" (MIT code, CC BY 4.0 weights) is a single self-reported post | No licence confirmed; some Arabic ASR checkpoints are described as under a commercial licence. Tarteel has no found public API | - | Verify the repo before reliance | Unverified (licences) |
| Seerah (Ibn Hisham/Ibn Ishaq translations, Al-Raheeq al-Makhtum), Khulafa and history sources, fiqh references by madhhab, comparative-religion sources, kids' content with clear licences | - | - | Searched once; nothing found on any. Do not assume public-domain status for modern translations; check each edition | - | - | Unverified |

## Gaps

- Commercial terms not confirmed for: Sunnah.com (site/API terms; /about returned 403), KFGQPC mushaf, Dorar (403), every tafsir edition, translations, Shia sources (including al-islam.org terms).
- Seerah/khulafa, fiqh references by madhhab, comparative religion, kids' content: searched once, nothing found.
- ASR/TTS/tashkeel: licences for pretrained checkpoints and training data largely unconfirmed (see rows).
- Policy note (R-07): Ja'fari content is blocked from the build until Ja'fari scholars sit on the scholarly board; the Ja'fari rows here are research only. Hanafi, Shafi'i, Maliki and Hanbali content is shown side by side.
- Ja'fari sources are unverified in both licence and API terms (Sistani.org, ThaqalaynAPI, al-islam.org, Al-Khoei: no licences found).
- The Quran Foundation terms are a revocable licence and bar redistribution of raw data and ML training/evaluation, so offline bundles or schools exporting data need QF Content Sync or QUL per-resource licences instead.
- Tanzil's "no alteration" rule constrains any text normalisation or diacritic stripping.

## References (seen 2026-12-09)

- https://tanzil.net/docs/text_license
- https://corpus.quran.com/license.jsp
- https://api-docs.quran.foundation/legal/developer-terms/ ; https://api-docs.quran.foundation/docs/connected-apps/
- https://qul.tarteel.ai/faq ; https://qul.tarteel.ai/resources
- https://sunnah.com/llms.txt ; https://sunnah.com/about ; https://github.com/sunnah-com/api
- https://quranenc.com/ta/browse/afar_hamza
- https://apps.apple.com/us/app/tarteel-%D8%AA%D8%B1%D8%AA%D9%8A%D9%84-ai-quran/id1391009396
- Other URLs are inline in the table rows above.

## Change log

- Merged the "Second-pass update" and "Third-pass update" tables into the single table above; removed those two sections.
- Replaced earlier rows: Quran Foundation (now primary-page read, Verified; earlier "Partially verified" and "terms read only via search excerpt" withdrawn), KFGQPC (fetch evidence added, still Unverified), Sunnah.com (merged with API row; still Partially verified), Dorar.net (Unverified upgraded to Partially verified by third pass; fetch still 403), Shia sources row split into Sistani.org, ThaqalaynAPI, al-islam.org, Al-Khoei, Arabic ASR/TTS row split into Whisper, CATT, Shakkala, Habibi-TTS, MADAR and a residual row.
- Dropped the "Seerah, Khulafa, fiqh references, comparative religion" and old "Not researched" rows; replaced by the third-pass "searched once, nothing found" row. Dropped the "Remaining gaps" lines in favour of the merged Gaps section.
- Disagreements: none requiring reconciliation beyond the status changes noted above (more recent kept).

## Update 2026-12-09 (P0-14/P0-15 retry). Append only.

| Item | Finding | Status |
|---|---|---|
| KFGQPC copyright and developer pages | Retried via alternatives. https://qurancomplex.gov.sa/copyright-2/ 404; https://qurancomplex.gov.sa/wp02/en/?p=19 404; https://qurancomplex.gov.sa/en/techquran/dev/ 404; https://fonts.qurancomplex.gov.sa/ redirects to home; web.archive.org blocked by the fetch tool; https://openhub.net/licenses/KFGQPC 403. Earlier attempts (dm.qurancomplex.gov.sa/en/?p=138) also 404. Three or more failures: official terms Unverified | Unverified (official) |
| KFGQPC licence, secondary | ScanCode LicenseDB (https://scancode-licensedb.aboutcode.org/kfgqpc-uthmanic-script-hafs.LICENSE) records a proprietary notice: the font is the Complex's property, with copying or modification needing express written approval. GitHub mirrors (nuqayah/qpc-fonts, ibnhazm/KFGQPC) carry no licence file and only link to the official pages. Third-party font sites say "freeware, non-commercial" with a warning that their text is auto-generated. Treat as restricted; written permission needed | Partially verified |
| QF developer terms | Page header "Last updated: 2026-11-20". See docs/research/26-quran-foundation-terms-analysis.md. /legal/api-terms/ is 404 | Verified (quoted excerpts; full page to be re-read) |
| QuranEnc | Re-publishing conditions read at https://quranenc.com/en/home/about (no modification, attribute publisher and source, version number, keep updated). Commercial use not stated | Verified (conditions); commercial Unverified |
| QUL FAQ | Commercial use allowed, check each resource; list pages show no per-resource licence | Verified (FAQ) |

## Change log (2026-12-09 review pass)
- R-15: QF terms label 'Verified (quoted excerpts; full page to be re-read)'; date aligned to 2026-11-20. R-07: Ja'fari policy note. No status upgraded.
