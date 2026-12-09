# 05 - Islamic LLM / AI platform directory

Research date: 2026-12-09 (initial pass and second pass, consolidated). Method: web search snippets plus a small number of direct page fetches. Status key: Verified = read on the primary page; Partially verified = secondary source or search excerpt only; Unverified = not confirmed. Scope limit: bounded passes; many cells are deliberately "Unverified" or "Not verified" rather than guessed. Nothing here is a legal opinion: every licence must be read in full before commercial use.

Vocabulary (kept distinct in every row): (A) Accreditation = formal accreditation by a recognised body; (B) Scholarly endorsement = named scholar or institution endorses; (C) Human-reviewed = vendor-stated or evidenced human review of content; (D) Vendor claim = unsupported claim by the vendor. No entry below was found to hold (A) status.

## Part 1. Directory

Each platform has one row in Table 1A (identity, coverage, accreditation, review, languages, availability) and one row in Table 1B (technical, licensing, reliability, fit). "Not verified" means not checked. Table 1B columns: API, Open source, Self-hosting, Commercial licensing, Citation capability, Reliability, Limitations, Integration suitability.

### Table 1A

| Model / Platform | Provider | Fiqh coverage | Islamic sources | Accreditation (A) | Scholarly endorsement (B) / human review (C) / vendor claim (D) | Languages | Voice | Availability, pricing (date seen) | Status |
|---|---|---|---|---|---|---|---|---|---|
| Ansari (ansari.chat) | Ansari Project (open-source community) | Not verified per madhhab; project describes a Fiqh encyclopedia (~18k pages) in retrieval | Quran, Hadith, Fiqh retrieval (self-reported slides) | None found | (D) self-described "experimental"; no (B) or (C) found | Not verified | Not verified | Public app (App Store listing exists); pricing not verified | Partially verified |
| Fanar / Fanar-Sadiq | QCRI, HBKU (Qatar) | Not verified | Sadiq: multi-agent, tool-augmented Islamic QA (arXiv 2603.08501, ACL 2026 industry track) | None found | None found | Arabic, English | Not verified | Platform access; terms not verified | Partially verified |
| ALLaM | SDAIA / HUMAIN | General, not Islamic-specific | General Arabic/English | None | None | Arabic, English | Not verified | Hugging Face (humain-ai/ALLaM-7B-Instruct-preview), Azure catalogue | Partially verified |
| Jais | G42 / Inception / MBZUAI | General | General Arabic | None | None | Arabic, English | Not verified | Open weights per press; some variants Llama-derived | Partially verified |
| AceGPT | KAUST / CUHK-SZ | General | General Arabic | None | None | Arabic | Not verified | Open weights; reportedly bound by Llama 2 licence (secondary source) | Unverified |
| Ask Ayatollah (iOS) | Unknown vendor (developer-run app) | Ja'fari (Sistani) | Teachings of Ayatollah Sistani; claims cited sources | None | (D) vendor claim; listing says consult authorised representatives. Not endorsed by the Office as far as verified | Unverified | Not verified | iOS app | Partially verified |
| Tarteel | Tarteel AI | Not applicable (recitation) | Quran text/audio | None | None | Arabic | Yes, voice is the product | App free tier; mistake detection in paid Premium (App Store, seen 2026-12-09) | Partially verified |
| AQSA | Yaqeen Institute | Not verified | Described as searching Yaqeen's library with referenced answers | None found | (C) vendor-stated: Yaqeen says its team verifies AI content before use. Human review is vendor-stated only | Not verified | Not verified | Not verified | Partially verified |
| Live Fatwas AI | Qatar Ministry of Awqaf / Islamweb | Madhhab coverage unknown | AI over the Islamweb fatwa archive (hundreds of thousands), per press (about Sept 2025) | None found | Scholars involved per press (not independently verified; treat as (C)/(D), not (A) or (B)) | Not verified | Not verified | Not verified | Partially verified |
| Dar al-Ifta (Egypt) | Dar al-Ifta | n/a | FatwaPro app exists (not confirmed to be AI) | n/a | n/a. Authority ruled AI tools impermissible for Quran interpretation and published a fatwa on AI for fatwas (not read). No official AI chatbot found | Not verified | Not verified | Not verified | Partially verified |
| Al-Azhar, SeekersGuidance, IslamQA | Various | n/a | n/a | n/a | n/a | n/a | n/a | No AI offering found in searches | Unverified |
| MuslimGPT, Muslim AI Companion (Aug 2025 press release), Islamic Guide Chat AI (Product Hunt) | Small vendors | Not verified | Not verified | None | (D) vendor claims only | Muslim AI Companion described as multilingual (press release) | Not verified | Not verified | Unverified |
| Quran Foundation / Quran.com API | Quran Foundation | n/a (text, translation, tafsir, audio) | See file 06 | n/a | n/a | Many | Audio (see file 06) | Free via OAuth client approval | Partially verified |
| Sunnah.com | Sunnah.com team | n/a | Hadith collections | n/a | n/a | Ar/En | n/a | API by access request | Partially verified |

### Table 1B

| Model / Platform | API | Open source | Self-hosting | Commercial licensing | Citation capability | Reliability evidence | Limitations | Integration suitability |
|---|---|---|---|---|---|---|---|---|
| Ansari | Not verified | Backend code on GitHub (ansari-backend); licence not read | Plausible | Not verified | Developer slides claim 65% of answers cite | Independent pilot (arXiv 2510.24438): GPT-4o 3.93 accuracy / 3.38 citation, Ansari 3.68 / 3.32, Fanar 2.76 / 1.82 on blog prompts (design: 50 prompts taken from scholars' blog titles, 150 essays, not live Q and A). In the paper's qualitative comparison Ansari received 116 'best' verdicts and 3 'worst'. The '200 pairwise comparisons' figure is NOT defined in the paper (inferred; do not quote). Authors are independent of Ansari (ITU, Qatar University, HBKU). Source arxiv.org/abs/2510.24438; qualitative counts per file 32, not re-read here | Small pilot, no independent audit of accuracy | Candidate reference architecture (RAG with citations); not a certified authority |
| Fanar / Fanar-Sadiq | Unclear | Open weights for some Fanar models claimed on a third-party mirror (Apache 2.0); Sadiq weights not confirmed released | Unclear | QCRI states Fanar-27B continues from Gemma-3-27B so Gemma terms apply | Not verified | Scored lowest of three in the 2510.24438 pilot (that pilot may predate Sadiq) | Licence and API unclear | Watch; verify licence on QCRI Hugging Face |
| ALLaM | Not verified | Weights public | Possible | ALLaM 1 licence bars using outputs to improve other LLMs; a third party claims Apache 2.0 (conflicting, unresolved) | Not verified | No Islamic evaluation found | Licence ambiguous | Possible Arabic backbone only; read LICENSE |
| Jais | Not verified | Open weights per press | Possible; licence per variant | Per-variant licence | Not verified | No Islamic evaluation found | Per-variant licence | Possible backbone only |
| AceGPT | - | Open weights | - | Reportedly Llama 2 licence (secondary source) | - | Not evaluated here | - | Low priority |
| Ask Ayatollah | None known | Not verified | Not verified | Not verified | Claims cited sources (vendor claim) | No evaluation found | No official Sistani AI chatbot found (https://www.sistani.org/english/send-question/); not endorsed as far as verified | Do not rely on; shows demand |
| Tarteel | No public developer API found. Tarteel also publishes QUL (see file 06) | Closed | No | Not verified | n/a | Not evaluated | Closed | Competitor/reference, not a component |
| AQSA | No API found | Not verified | Not verified | Not verified | Referenced answers (described) | Not evaluated | Human review is vendor-stated | Not verified |
| Live Fatwas AI | API unknown | Not verified | Not verified | Not verified | Not verified | Not evaluated | Madhhab coverage, API unknown | Not verified |
| Dar al-Ifta | n/a | n/a | n/a | n/a | n/a | n/a | Implication: AI tafsir features are contested by a major authority | Not applicable |
| Al-Azhar / SeekersGuidance / IslamQA | n/a | n/a | n/a | n/a | n/a | n/a | No AI offering found | n/a |
| MuslimGPT etc. | Not verified | Not verified | Not verified | Not verified | Not verified | Not evaluated | Vendor claims only, no accreditation | Not verified |
| Quran Foundation / Quran.com API | See file 06 | See file 06 | See file 06 | Terms prohibit training, fine-tuning or evaluating models on QF content (https://api-docs.quran.foundation/legal/developer-terms/, status Verified (quoted excerpts; full page to be re-read)); any Islamic evaluation set needs other licensed text | n/a | n/a | Not an LLM | Content backbone |
| Sunnah.com | API by request | n/a | n/a | See file 06 | n/a | n/a | Not an LLM | See file 06 |

### Detail notes (sources for second-pass rows)

- AQSA: Yaqeen's statement of its AI approach: https://yaqeeninstitute.org/read/paper/how-yaqeen-institute-approaches-ai-integrating-technology-with-islamic-ethics-essay
- Live Fatwas AI: https://thepeninsulaqatar.com/editorial/09/09/2025/a-bold-digital-step-for-fatwas
- Dar al-Ifta: ruling against AI for Quran tafsir https://propakistani.pk/2026/01/28/fatwa-issued-against-use-of-ai-for-quran-tafseer/ ; fatwa on AI for fatwas https://dar-alifta.org/en/fatwa/details/22255/using-ai-applications-to-obtain-fatwas (not read)
- Muslim AI Companion: https://www.benzinga.com/content/46909283/muslim-ai-companion-launches-as-multilingual-islamic-assistant-for-global-muslim-community

## Madhhab coverage gaps

- Hanafi, Shafi'i, Maliki, Hanbali: no LLM found with formal accreditation by a recognised body. Not verified whether any provides per-madhhab answering; the FiqhQA benchmark (arXiv 2508.08287) exists specifically to test madhhab-categorised rulings.
- Ja'fari: only vendor-claimed apps found (Ask Ayatollah, a developer-run app). No official Sistani AI chatbot found. A 2024 Religions article concludes generative AI is not yet suitable for Shi'i ijtihad. Treat as a gap (Partially verified).
- No genuinely accredited Islamic LLM was found for any madhhab. "Not found" is not proof of absence.

## Alternative: general LLM + RAG over authenticated corpora with scholar supervision

Evidence found:
- IslamicMMLU (arXiv 2603.23750): 10,013 MCQs (Quran 2,013, Hadith 4,000, Fiqh 4,000); Quran-track scores spread from 99.3% to 32.4% across models; includes a madhhab-bias task. Model-by-model figures not read.
- IslamicFaithQA (2601.07528) tests hallucination and abstention; FiqhQA (2508.08287) tests madhhab rulings and abstention, but a critique notes synthetic single-LLM answers.
- IslamicEval 2025 shared task targeted hallucinated Quran/Hadith content (13 teams).
- Survey 2606.16629 and chatbot review 2601.06092 argue chatbots prioritise fluency over verification of citations.
- RAG study on Quranic studies, 13 open-source models: arXiv 2503.16581 (not read in detail).

Realistic design (my inference, not a published result): keep verse and hadith text out of the model's generation entirely; retrieve by ID from the licensed corpus, quote verbatim, and have the UI render the quoted text from the database instead of the model. Verify every citation programmatically, abstain when retrieval is weak, route fiqh rulings to a "this is a general explanation, ask a qualified scholar" flow, and gate by madhhab setting. Known failure modes: fabricated verses or hadith, wrong grading, blending madhhabs, over-confident rulings, weak Arabic handling. Scholar review must be a named, ongoing process; no benchmark number substitutes for it. Kids and school audiences should get restricted, pre-approved content rather than free-form fatwa chat.

## References (all seen 2026-12-09)

- Ansari search results and slides: https://www.slideshare.net/slideshow/advances-in-ai-assistants-for-enhancing-qur-anic-understanding-the-ansari-chat-journey/283120585 ; https://github.com/ansari-project/ansari-backend
- Pilot comparison: https://arxiv.org/html/2510.24438v1
- Fanar-Sadiq: https://arxiv.org/abs/2603.08501 ; Fanar 2.0: https://qcai.qcri.org/?p=5258
- IslamicMMLU: https://arxiv.org/pdf/2603.23750 ; IslamicFaithQA: https://www.arxiv.org/pdf/2601.07528 ; FiqhQA: https://arxiv.org/html/2508.08287v1
- Chatbot review: https://arxiv.org/html/2601.06092v1 ; survey: https://arxiv.org/html/2606.16629 ; RAG Quran: https://arxiv.org/html/2503.16581v1
- ALLaM licence: https://ibm.com/docs/en/SSYOK8/wsj/analyze-data/assets/ALLaM_1_License.pdf ; model card https://huggingface.co/humain-ai/ALLaM-7B-Instruct-preview
- Licensing overview (secondary): https://arabicagenticai.pages.dev/arabic-llms/open-source-vs-proprietary/
- Ask Ayatollah: https://apps.apple.com/ae/app/ask-ayatollah/id6741738136 ; Religions 2024: https://doaj.org/article/452361ad38e2405f94eff5ddeb3a3b79 ; Harvard roundtable: https://cyber.harvard.edu/story/2025-04/roundtable-chatgpt-and-marja ; Sistani Office questions page: https://www.sistani.org/english/send-question/
- Tarteel: https://apps.apple.com/us/app/tarteel-%D8%AA%D8%B1%D8%AA%D9%8A%D9%84-ai-quran/id1391009396
- Quran Foundation terms: https://api-docs.quran.foundation/legal/developer-terms/

## Change log

- Merged the "Second-pass update" table into Part 1; no first-pass row was contradicted on substance, so no disagreements arise.
- Removed the single combined "MuslimGPT, Deen apps, IslamQA, Islamweb, SeekersGuidance, Yaqeen, Dar al-Ifta, Al-Azhar ..." Unverified "not researched" row; replaced by individual rows (AQSA, Live Fatwas AI, Dar al-Ifta, Al-Azhar/SeekersGuidance/IslamQA, MuslimGPT group).
- Added rows AQSA, Live Fatwas AI, Dar al-Ifta; folded the Ja'fari and Quran Foundation terms findings into the Ask Ayatollah and QF rows and the gaps section.
- Split the wide table into 1A and 1B and aligned columns to the brief; separated Accreditation (A) from scholarly endorsement (B), human review (C) and vendor claim (D). Voice, Open source and Self-hosting were separate columns and where not previously stated are marked "Not verified".
- Original single-table "Fit for our apps" became "Integration suitability"; "Citation and reliability evidence" split into Citation capability and Reliability evidence.

## Change log (2026-12-09 review pass)
- R-11: Ansari pilot now reports both results (accuracy and citation scores, and 116 best vs 3 worst), the 50-prompt design, and that '200 comparisons' is undefined. R-15: QF terms label softened to 'Verified (quoted excerpts; full page to be re-read)'. No other status changed.
