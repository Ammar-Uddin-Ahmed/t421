# 00 - Executive Summary, Index and Owner Decisions (draft v1, 2026-12-09)

**Scope reminder:** two apps, four surfaces: Quran and Islamic learning (mobile + web) and Arabic learning (mobile + web), on one shared layer for schools, boards, teachers, parents, human and AI experts, gamification and assessment. This is a research and planning pack. No development, purchase, contact with authorities or commitment to providers has been done.

## 1. What this pack found (read this first)

1. **No reference app has formal accreditation or named scholarly review.** Across the five Quran apps, none showed an accreditation or a named-scholar endorsement. Adnan's King Fahd Complex text and Maknoon partnership are vendor claims. Learn Quran Tajwid claims "sanad scholars" but names none. Four of the five do not say where their Quran text comes from. None of the eight Arabic apps states a content-review process. (02a s4, 02b)
2. **Being transparent about authenticity is a real, cheap lead.** Naming the text source, translator, tafsir author, riwaya and reviewer on every item beats most of the market. (02a W10-W12)
3. **No genuinely accredited Islamic LLM was found for any madhhab.** That is absence of evidence, not proof. Ja'fari has only a vendor-claimed app; a 2024 article says generative AI is not yet suitable for Shi'i ijtihad. In an independent pilot, a general model scored slightly above Ansari on accuracy and citation. Egypt's Dar al-Ifta reportedly ruled AI tools impermissible for Quran interpretation (Jan 2026). (05)
4. **Recommended AI design (our inference, not a published result):** retrieval over a licensed corpus; quotes rendered verbatim from the database; citations verified in code; abstain when retrieval is weak; named scholar oversight; fatwa-type questions escalate to a human. (05, 04)
5. **Licensing can block the plan.** Quran Foundation terms (read from the primary page, 2026-11-19 version) allow commercial apps but bar redistribution, limit caching to a week, are revocable and **prohibit training or evaluating models on its content**. The Quranic Arabic Corpus is GPL v3. Sunnah.com has no stated commercial licence. KFGQPC's copyright page could not be read. (06)
6. **Almost no authority publishes an app-approval route, cost or timeline.** KSA, GCC and Pakistan show no public SSO or app approval; access probably needs partnerships or tenders. Accreditation in one country does not transfer. (11)
7. **Gaps no competitor fills:** automatic tajweed scoring; teacher/school tools; Quran web apps; documented accessibility; per-accent validated speech feedback for Arabic; school or embassy products. (02a W1, W15-W17; 02b W8)
8. **Child voice is a hard technical risk.** Largest Arabic child dataset found: about 288 children. No vendor states child-speech accuracy for Arabic. Whisper large-v3 scored about 15.8% WER on MSA but about 57.9% on dialects (one zero-shot study). (02b s6)
9. **Evidence for gamification on children is thin.** Leaderboards/badges lowered motivation in one university study; Roblox faces state attorney-general suits (allegations, denied); Quranly users complain of harsh streak resets. Design: grace days, no public child rankings, adult-controlled groups. (12)
10. **Costs:** LLM and speech prices were checked against official pages in part (Anthropic verified; OpenAI/Gemini partial; Google speech unverified). Human scholar review and teaching time probably dominate variable cost (inference). School prices are mostly quote-only. (15)

## 2. Corrections to the 1 Dec internal notes and our own earlier drafts

- Adnan "ad-free" is **unverified** (a tracker lists Android ads and SDKs). iOS rating is 4.3 from 3.1K, not 4.0 from 13.8K. "Few reciters" is outdated.
- Learn Quran Tajwid has 9 UI languages (not 6); lifetime price $48.99-67.
- Lahja/Tahki are two different apps. Kaleela is 4.6 (248), and its "voice recognition" is not on its listing.
- "Speak Saudi": not found after repeated attempts. Arabius is the closest.
- Saudi PDPL has **no age threshold**; the earlier "under 13" claim was wrong. Malaysia's Quran-text licensing sits with the Home Ministry (KDN), not JAKIM. UAE fee/timeline claims were discarded as unsupported. Kahoot school prices from search summaries were wrong and replaced.
(Full lists: 02a s6, 02b s8, files 04, 11, 15.)

## 3. Deliverable status

| # | Deliverable | File | Status |
|---|---|---|---|
| 01 | Executive summary | this file | Draft v1 |
| 02 | Analysis of the existing apps | 02a (Quran refs), 02b (Arabic refs) | Done, sourced; apps not run, Google Play unread |
| 03 | Language and voice comparison | 02a s3, 02b s5-6 | Exists as sections; not yet merged into one table |
| 04 | Authenticity and accreditation | 04 | Partially verified (search summaries and law-firm notes) |
| 05 | Islamic LLM directory | 05 | Partial; second-pass sections supersede old rows |
| 06 | Knowledge source directory | 06 | Partial; seerah, fiqh, comparative religion, kids' sources Unverified |
| 07 | Master feature register | 07 | Draft v1 (about 90 rows) |
| 08 | Weaknesses and solutions | 02a s5 (W1-W19), 02b s7 | Done within files; not yet merged |
| 09 | Audience requirements | spec PDF A2 plus 07 audience column | Not yet written as a separate document |
| 10 | AI and scholar governance | 04, 05, 07 (F-060 to F-066) | Outline only |
| 11 | Country accreditation roadmap | 11 | Partially verified; costs and timelines "not publicly stated" |
| 12 | Gamification strategy | 12 | Partial evidence |
| 13 | Child safety and privacy | 13 | Partially verified |
| 14 | Technical architecture | 14 | Options only; vendors mostly Unverified |
| 15 | Business model and cost | 15 | Mixed: some prices verified, usage volumes are assumptions |
| 16 | Product roadmap | section 5 below | Proposal |
| 17 | Risks and owner decisions | sections 4 and 6 below | Draft |
| 18 | References | each file's reference list | Not consolidated |

**Not done:** an independent completeness review by a second reviewer, consolidation of the second-pass sections into clean tables, and any field testing of competitor apps.

## 4. Release gates (mandatory, not optional)

1. **Authenticity gate:** every religious item has a named source, grade (hadith), reviewer and version; AI cannot publish without human approval; AI cannot fabricate verses, hadith or rulings.
2. **Child safety gate:** no third-party ad SDKs in child accounts, parental consent per country, moderated social features, child-safe AI, no public child identity, no chance-based rewards.
3. **Privacy gate:** audio retention limits, no training on child audio, regional data handling for schools and embassies, deletion on request.
4. **Accessibility gate:** WCAG 2.2 AA tested, Arabic screen-reader labels.
5. **Legal gate:** content licences confirmed in writing for every Quran, tafsir, hadith and audio source used commercially.

## 5. Proposed phasing (for approval, not a commitment)

| Phase | Focus | Why this order |
|---|---|---|
| 0 | Resolve licences (Quran Foundation or KFGQPC/Tanzil, hadith source), appoint a scholarly board, decide madhhab policy | Blocks everything religious |
| 1 | Shared layer: identity, consent, CMS with approval workflow, LMS basics, parent/teacher dashboards | Needed by both apps and by schools |
| 2 | Quran app: text, translation, tafsir, hifz with word-level checking, kid reader, Qaida, tajweed course | Closest to proven competitor features |
| 3 | Arabic app: Saudi/Gulf first, per-accent speech validation, placement, spaced repetition | Differentiator, but needs accent reviewers and test sets |
| 4 | New content: stories, hadith by stories, seerah, Khulafa, social responsibility | Needs source licences and depiction rules |
| 5 | Gamification and social features, school competitions | After child-safety gates pass |
| 6 | Tournaments, prizes, comparative religion, automatic tajweed research | Needs legal review and validation |

## 6. Decisions needed from the owner

1. **Confirm the structure:** two apps on a shared layer (as the 1 Dec spec) or one merged app. The register is built to work for either.
2. **Madhhab policy:** which schools to support at launch, and how differences of opinion are presented. No accredited model exists for any school.
3. **Scholarly board:** who appoints it, how many, which traditions. Without named reviewers, "authentic" is a claim, not a fact.
4. **Quran text and audio source:** KFGQPC (licence unread), Tanzil (CC BY 3.0, verbatim, attribution) or Quran Foundation API (cannot be used for model training or evaluation).
5. **AI scope:** may AI answer open religious questions at all, given the Dar al-Ifta position and the benchmark evidence? Recommended default: AI explains and cites approved content only, and escalates anything else.
6. **Prophet and Companion depiction policy** for kids' stories.
7. **Launch markets and entry route** (direct-to-family and Islamic schools versus board approval, which has no public route in KSA, GCC or Pakistan).
8. **Authorisation to contact** bodies and vendors (Sunnah.com, KFGQPC, scholarly bodies, school authorities). Nothing has been sent.
9. **Prizes and physical gifts:** whether to pilot at all before counsel reviews each market.
10. **Budget assumptions:** replace the placeholder usage volumes and overhead factor in file 15.

## 7. Top risks

| Risk | Impact | Mitigation |
|---|---|---|
| Content licences block or revoke access (Quran Foundation revocable; no model-training rights) | High | Licence-by-source register; secure written terms; avoid single-provider dependency |
| AI gives wrong religious guidance | High, reputational | Retrieval-first, abstain, escalate, scholar audit |
| Child voice accuracy low | Medium | No automated scoring for young children until validated; collect consented data |
| No public approval route in KSA, GCC, Pakistan | Medium | Direct markets first; partnerships later |
| Legal gaps in contests, gifts, minors' data | Medium | Counsel per market before any prize pilot |
| Evidence gaps in this pack | Medium | Treated as Unverified; second review before external use |

## 8. What this pack should not be used to claim

It does not show that any app lacks a feature, only that we did not find it. It does not establish accreditation requirements with cost or timeline for any country. It does not select a technology stack. Treat Partially verified and Unverified items as open questions until checked against primary sources.
