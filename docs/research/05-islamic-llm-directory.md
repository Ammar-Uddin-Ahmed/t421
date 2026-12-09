# 05 - Islamic LLM / AI platform directory

Research date: 2026-12-09. Method: web search snippets plus a small number of direct page fetches. Status key: Verified = read on the primary page; Partially verified = secondary source or search excerpt only; Unverified = not confirmed. Scope limit: this was a bounded pass (about 10 searches); many cells are deliberately "Unverified" rather than guessed. Nothing here is a legal opinion: every licence must be read in full before commercial use.

Accreditation vocabulary (kept distinct): (A) formal accreditation by a recognised body, (B) named scholarly endorsement, (C) human-reviewed content, (D) unsupported vendor claim. No entry below was found to hold (A) status.

## Part 1. Directory

| Platform | Provider | Fiqh coverage | Sources used | Accreditation | Languages / voice | Availability, pricing (date seen) | API / weights / self-host | Citation and reliability evidence | Limitations | Fit for our apps | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Ansari (ansari.chat) | Ansari Project (open-source community) | Not verified per-madhhab; project describes a Fiqh encyclopedia (~18k pages) in retrieval | Quran, Hadith, Fiqh retrieval (self-reported slides) | (D)/none found. Self-described "experimental" | Not verified | Public app (App Store listing exists); pricing not verified | Backend code on GitHub (ansari-backend); licence not read; self-hosting plausible | Developer slides claim 65% of answers cite. Independent pilot (arXiv 2510.24438): GPT-4o 3.93 accuracy / 3.38 citation, Ansari 3.68 / 3.32, Fanar 2.76 / 1.82 on blog prompts; 200 pairwise comparisons | Small pilot, no independent audit of accuracy | Candidate reference architecture (RAG with citations); not a certified authority | Partially verified |
| Fanar / Fanar-Sadiq | QCRI, HBKU (Qatar) | Not verified | Sadiq: multi-agent, tool-augmented Islamic QA (arXiv 2603.08501, ACL 2026 industry track) | None found | Arabic and English | Platform access; terms not verified | Open weights for some Fanar models claimed on a third-party mirror (Apache 2.0); QCRI states Fanar-27B continues from Gemma-3-27B so Gemma terms apply; Sadiq weights not confirmed released | Scored lowest of three in the 2510.24438 pilot (note: that pilot may predate Sadiq) | Licence and API unclear | Watch; verify licence on QCRI Hugging Face | Partially verified |
| ALLaM | SDAIA / HUMAIN | General, not Islamic-specific | General Arabic/English | None | Arabic, English | Hugging Face (humain-ai/ALLaM-7B-Instruct-preview), Azure catalogue | Weights public; ALLaM 1 licence bars using outputs to improve other LLMs; a third party claims Apache 2.0 (conflicting) | No Islamic evaluation found | Licence ambiguous | Possible Arabic backbone only; read LICENSE | Partially verified |
| Jais | G42 / Inception / MBZUAI | General | General Arabic | None | Arabic, English | Open weights per press; some variants Llama-derived | Self-host possible; licence per variant | No Islamic evaluation found | Per-variant licence | Possible backbone only | Partially verified |
| AceGPT | KAUST / CUHK-SZ | General | General Arabic | None | Arabic | Open weights; reportedly bound by Llama 2 licence (secondary source) | - | Not evaluated here | - | Low priority | Unverified |
| Ask Ayatollah (iOS) | Unknown vendor | Ja'fari (Sistani) | Teachings of Ayatollah Sistani, claims cited sources | (D) vendor claim; listing says consult authorised representatives | Unverified | iOS app | None known | No evaluation found | Not endorsed by the Office as far as verified | Do not rely on; shows demand | Partially verified |
| Tarteel | Tarteel AI | Not applicable (recitation) | Quran text/audio | None | Arabic; voice is the product | App free tier; mistake detection in paid Premium (App Store, seen 2026-12-09) | No public developer API found. Tarteel also publishes QUL (see file 06) | Not evaluated | Closed | Competitor/reference, not a component | Partially verified |
| MuslimGPT, Deen apps, IslamQA, Islamweb, SeekersGuidance, Yaqeen, Dar al-Ifta, Al-Azhar digital offerings | Various | Various | Various | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Unverified. Not researched in this pass; do not assume they exist as described |
| Quran Foundation / Quran.com API | Quran Foundation | n/a (text, translation, tafsir, audio) | See file 06 | n/a | Many | Free via OAuth client approval | See file 06 | n/a | Not an LLM | Content backbone | Partially verified |
| Sunnah.com | Sunnah.com team | n/a | Hadith collections | n/a | Ar/En | API by access request | See file 06 | n/a | Not an LLM | See file 06 | Partially verified |

## Madhhab coverage gaps

- Hanafi, Shafi'i, Maliki, Hanbali: no LLM found with formal accreditation by a recognised body. Not verified whether any provides per-madhhab answering; the FiqhQA benchmark (arXiv 2508.08287) exists specifically to test madhhab-categorised rulings.
- Ja'fari: only vendor-claimed apps found (Ask Ayatollah). A 2024 Religions article concludes generative AI is not yet suitable for Shi'i ijtihad. Treat as a gap.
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
- Ask Ayatollah: https://apps.apple.com/ae/app/ask-ayatollah/id6741738136 ; Religions 2024: https://doaj.org/article/452361ad38e2405f94eff5ddeb3a3b79 ; Harvard roundtable: https://cyber.harvard.edu/story/2025-04/roundtable-chatgpt-and-marja
- Tarteel: https://apps.apple.com/us/app/tarteel-%D8%AA%D8%B1%D8%AA%D9%8A%D9%84-ai-quran/id1391009396

## Second-pass update (2026-12-09). Supersedes the "Unverified" row for MuslimGPT/Deen/IslamQA/etc.

| Platform | Finding | Status |
|---|---|---|
| AQSA (Yaqeen Institute) | Described as searching Yaqeen's library with referenced answers; Yaqeen says its team verifies AI content before use (https://yaqeeninstitute.org/read/paper/how-yaqeen-institute-approaches-ai-integrating-technology-with-islamic-ethics-essay). No API found. Human review is vendor-stated | Partially verified |
| Live Fatwas AI (Qatar Ministry of Awqaf / Islamweb) | AI over the Islamweb fatwa archive (hundreds of thousands), with scholars involved, per press (https://thepeninsulaqatar.com/editorial/09/09/2025/a-bold-digital-step-for-fatwas, about Sept 2025). Madhhab coverage, API unknown | Partially verified |
| Dar al-Ifta (Egypt) | FatwaPro app exists (not confirmed to be AI). Dar al-Ifta ruled AI tools impermissible for Quran interpretation (https://propakistani.pk/2026/01/28/fatwa-issued-against-use-of-ai-for-quran-tafseer/) and published a fatwa on AI for fatwas (https://dar-alifta.org/en/fatwa/details/22255/using-ai-applications-to-obtain-fatwas, not read). No official AI chatbot found. Implication: AI tafsir features are contested by a major authority | Partially verified |
| Al-Azhar, SeekersGuidance, IslamQA | No AI offering found in searches | Unverified |
| MuslimGPT, Muslim AI Companion (Aug 2025 press release), Islamic Guide Chat AI (Product Hunt) | Small vendors; vendor claims only, no accreditation (https://www.benzinga.com/content/46909283/muslim-ai-companion-launches-as-multilingual-islamic-assistant-for-global-muslim-community) | Unverified |
| Ja'fari | No official Sistani AI chatbot found (https://www.sistani.org/english/send-question/); Ask Ayatollah is a developer-run app. Gap stands | Partially verified |
| Quran Foundation terms | Prohibit training, fine-tuning or evaluating models on QF content; any Islamic evaluation set needs other licensed text (https://api-docs.quran.foundation/legal/developer-terms/) | Verified |
