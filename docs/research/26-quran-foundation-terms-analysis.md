# 26 - Quran Foundation terms: engineering analysis (P0-14)

Date seen: 2026-12-09. Engineering reading, not legal advice. Recommend only; the owner decides.

## 1. Primary pages checked

| Page | Result | Status |
|---|---|---|
| https://api-docs.quran.foundation/legal/developer-terms/ | Fetched. Header "Last updated: 2026-11-20" (file 06 recorded 2026-11-19; use the page's date). No numbered sections; bold topic labels only | Verified (but the fetch tool returns excerpts of 125 characters or fewer; full sentences below are partly paraphrase and marked so) |
| https://api-docs.quran.foundation/docs/connected-apps/ | Fetched | Verified |
| https://api-docs.quran.foundation/legal/api-terms/ | HTTP 404 | No separate "API terms" page found at that URL |

The developer-terms fetch tool caps quotes. Short quotes are exact; anything not in quotation marks is a paraphrase. Before relying on any clause, the owner should read the page itself.

## 2. Clauses

| Topic | Wording (exact quotes in quotation marks) |
|---|---|
| Commercial use | "The APIs are provided free of charge." "A Developer may charge for an Application, offer subscriptions or in-app purchases, display advertising" (list continues; donations and freemium per file 06). Connected Apps page: charging, ads and donations "can be permitted", disclose the model in the app; status, ranking and placement "cannot be bought" |
| Redistribution | Not permitted: "Selling, sublicensing, or redistributing Quran Foundation Content or raw API data". "Offering Quran Foundation Content or raw API data to others as data is not permitted." "Including Quran Foundation Content or raw API data in a public source-code repository, package, or other downloadable data file is redistribution." |
| Caching | Prohibited uses include caching or storing content "longer than 1 week", except through Content Sync, certain font and Mushaf files, or offline recitation downloads (paraphrase). "Recording files kept on a Developer's servers, or on a device without meeting the offline download conditions above, may be cached or stored for no longer than 1 week." |
| Offline | "Content Sync is the only permitted path for obtaining and maintaining an offline copy" and "do not build an offline copy from regular API responses." Sync at least every 7 days when connectivity allows (paraphrase). "An Application may let end users download recitation audio for offline listening and keep it on their device for as long as they want, with no 1-week limit." |
| Training, fine-tuning, evaluating | Prohibited use no. 4 (of 7): using QF Content or User Data "to train, fine-tune, evaluate, or otherwise develop machine-learning or artificial-intelligence models." (the same item also bars advertising profiles and biometric identifiers). "Quran Foundation does not grant consent or exceptions for these uses." Connected Apps page: "Do not train models on Quran Foundation user data or restricted content without written permission." (This is inconsistent with "no exceptions": the second page implies written permission may exist. Ambiguity A1.) |
| RAG and embeddings | "Retrieval-augmented generation (RAG) within the Application is distinct from training". But "Quran Foundation Content retained for retrieval, including content-derived embeddings that reproduce or permit reconstruction of it" stays under the storage and use limits (partly paraphrase). "Derived Materials that include or permit reconstruction of Quran Foundation Content" are also restricted |
| Attribution | Allowed "provided that the Developer credits Quran Foundation in a reasonably accessible place" in the app or its credits. For audio, "the Application credits Quran Foundation and the reciter" |
| Revocation | "Quran Foundation may suspend or revoke Developer's API credentials, immediately and without liability". "Quran Foundation may terminate these Terms upon 30 days' notice or immediately for breach." "Upon termination, all licenses automatically terminate" (content deleted afterwards, per file 06) |
| Children's apps | No clause on age, children or minors found on the developer-terms page. Silence is not permission. AI section on Connected Apps: "AI must not rewrite or replace Quranic Arabic, named translations, tafsir quotations, or sourced hadith"; "Do not present AI output as binding religious authority, fatwas, halal or haram verdicts." |

Ambiguity A2: "User Data" is used in the ML clause. Whether a learner's recitation audio sent to our own ASR is "QF User Data" (data of users who signed in through QF OAuth) is not defined in what we read. We would not use QF OAuth in the slice.

## 3. Our uses against the ML clause

Assumes QF content (text, translations, tafsir, audio) would be fetched through the QF API. If the text comes from Tanzil (the slice), none of this applies to it.

| Use | Verdict | Deciding clause and reasoning |
|---|---|---|
| (a) ASR scoring of a learner's recitation against the Quran text | Ambiguous | Scoring is a runtime comparison (alignment, edit distance); it does not train anything. Outside if the reference text only feeds a comparator. Inside if QF audio or text is used to tune thresholds, calibrate, or "evaluate" the ASR model (our model evaluation = "evaluate ... models"). Also any retained reference data must respect the 1-week cache rule |
| (b) Test set to measure an AI teacher's answer quality | Clearly inside | "evaluate" is named in the prohibited-use item; "no exceptions". A test set whose gold answers contain QF translations or tafsir is evaluating a model on QF content. A set built from Tanzil text plus our own authored questions is outside |
| (c) RAG over translations/tafsir | Ambiguous, leaning outside for live retrieval | RAG "within the Application is ... distinct from training". But retained retrieval content and reconstructable embeddings stay restricted: a vector store of QF tafsir kept longer than 1 week, or outside Content Sync, would break caching; embeddings are not safe if they permit reconstruction. Also any offline evaluation of RAG quality on QF content falls under (b) |
| (d) Fine-tuning | Clearly inside | "train, fine-tune ... or otherwise develop". Prohibited, no exceptions |

## 4. Options

1. Use sources with no such limit for anything model-related: Tanzil text (CC BY 3.0, no ML restriction in the text we read; check "verbatim" duty), and per-resource QUL/QuranEnc items whose terms we verify (see file 27). KFGQPC text only after written permission.
2. Keep QF content out of all eval, test, training and embedding stores. Keep it as display-only, fetched live, cached at most 1 week, with a code-level tag preventing QF rows from entering eval or index jobs.
3. Request written clarification on A1, A2, and whether vector indexes with sync-refresh are acceptable (draft in file 27, to be approved by the owner; nothing sent).

## 5. Recommendation (not a decision)

Option 1 plus 2 now, because they need no one's permission and keep Phase 3 unblocked; hold option 3 until the owner confirms a feature actually needs QF content in RAG or evaluation. Do not rely on the Connected Apps "written permission" wording alone: the developer-terms page says no exceptions.

## 6. Limits

Excerpt-based quotes; no legal review; terms changed within a month (2026-11-19 to 2026-11-20), so re-check before each release. Re-fetch the full page to confirm exact wording.
