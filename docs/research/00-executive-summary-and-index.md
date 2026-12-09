# 00 - Executive Summary, Index and Owner Decisions (draft v2, 2026-12-09; updated after the independent review in file 32)

**Scope reminder:** two apps, four surfaces: Quran and Islamic learning (mobile + web) and Arabic learning (mobile + web), on one shared layer for schools, boards, teachers, parents, human and AI experts, gamification and assessment. This is a research and planning pack. No development, purchase, contact with authorities or commitment to providers has been done.

## 1. What this pack found (read this first)

1. **No reference app has formal accreditation or named scholarly review.** Across the five Quran apps, none showed an accreditation or a named-scholar endorsement. Adnan's King Fahd Complex text and Maknoon partnership are vendor claims. Learn Quran Tajwid claims "sanad scholars" but names none. Four of the five do not say where their Quran text comes from. None of the eight Arabic apps states a content-review process. (02a s4, 02b)
2. **Being transparent about authenticity is a real, cheap lead.** Naming the text source, translator, tafsir author, riwaya and reviewer on every item beats most of the market. (02a W10-W12)
3. **No genuinely accredited Islamic LLM was found for any madhhab.** That is absence of evidence, not proof. Ja'fari has only a vendor-claimed app; a 2024 article says generative AI is not yet suitable for Shi'i ijtihad. In an independent pilot (50 prompts, 150 essays), a general model scored slightly above Ansari on accuracy (3.93 vs 3.68) and citation (3.38 vs 3.32), while Ansari received far more "best" verdicts than "worst" (116 vs 3) in the paper's qualitative comparison. Egypt's Dar al-Ifta reportedly ruled AI tools impermissible for Quran interpretation (Jan 2026). (05)
4. **Recommended AI design (our inference, not a published result):** retrieval over a licensed corpus; quotes rendered verbatim from the database; citations verified in code; abstain when retrieval is weak; named scholar oversight; fatwa-type questions escalate to a human. (05, 04)
5. **Licensing can block the plan.** Quran Foundation terms (primary page "Last updated: 2026-11-20"; Verified from quoted excerpts, full page to be re-read before relying on exact wording) allow commercial apps but bar redistribution, limit caching to a week, are revocable and **prohibit training or evaluating models on its content**. The Quranic Arabic Corpus is GPL v3. Sunnah.com has no stated commercial licence. KFGQPC's copyright page could not be read. (06)
6. **Almost no authority publishes an app-approval route, cost or timeline.** KSA, GCC and Pakistan show no public SSO or app approval; access probably needs partnerships or tenders. Accreditation in one country does not transfer. (11)
7. **Gaps no competitor fills:** automatic tajweed scoring; teacher/school tools; Quran web apps; documented accessibility; per-accent validated speech feedback for Arabic; school or embassy products. (02a W1, W15-W17; 02b W8)
8. **Child voice is a hard technical risk.** Largest Arabic child dataset found: about 288 children. No vendor states child-speech accuracy for Arabic. Whisper large-v3 scored about 15.8% WER on MSA but about 57.5% on dialects (one zero-shot study; the seven dialects tested include no Saudi or Najdi set, and Saudi/Gulf is the planned launch accent). (02b s6)
9. **Evidence for gamification on children is thin.** Leaderboards/badges lowered motivation in one university study; Roblox faces state attorney-general suits (allegations, denied); Quranly users complain of harsh streak resets. Design: grace days, no public child rankings, adult-controlled groups. (12)
10. **Costs:** LLM and speech prices were checked against official pages in part (Anthropic verified; OpenAI/Gemini partial; Google speech unverified). On the model's assumptions (all inputs are assumptions): scholar review dominates at small scale (about 70% of cost); speech and live video dominate at medium and large scale; AI tokens are about 5 to 17%; premium revenue alone does not cover cost. School prices are mostly quote-only. (15)
11. **Our own build is further from the brief than the earlier notes said (file 33, read from the code).** Today there is ONE web site with two track pages, not two web apps, and the two mobile builds differ only by name, id, icon colour and one Home tile. The Quran text file is not in the repo, so there is no Quran text to show and no reader on any surface; Quran lesson pages print a typed Bismillah. Child safety: no age signal is collected, "child" is a label no code acts on, children appear on the leaderboard by default, and live sessions use public Jitsi rooms with no lobby or token whose links still work after the session. API tokens never expire and there is no password reset. 176 backend tests exist but none were run. (33, 08 O-1 and O-16 to O-21)

## 2. Corrections to the 1 Dec internal notes and our own earlier drafts

- Adnan "ad-free" is **unverified** (a tracker lists Android ads and SDKs). iOS rating is 4.3 from 3.1K, not 4.0 from 13.8K. "Few reciters" is outdated.
- Learn Quran Tajwid has 9 UI languages (not 6); lifetime price $48.99-67.
- Lahja/Tahki are two different apps. Kaleela is 4.6 (248), and its "voice recognition" is not on its listing.
- "Speak Saudi": not found after repeated attempts. Arabius is the closest.
- Saudi PDPL: no age threshold was found in the Executive Regulations as summarised by one law firm (guardian consent for those lacking legal capacity, Art. 13); some secondary sources still say "under 13". The Arabic text has not been read, so treat the earlier "under 13" claim as withdrawn but unresolved. Malaysia's Quran-text licensing sits with the Home Ministry (KDN), not JAKIM. UAE fee/timeline claims were discarded as unsupported. Kahoot school prices from search summaries were wrong and replaced.
(Full lists: 02a s6, 02b s8, files 04, 11, 15.)

## 3. Deliverable status

| # | Deliverable | File | Status |
|---|---|---|---|
| 01 | Executive summary | this file | Draft v2 |
| 02 | Analysis of the existing apps | 02a (Quran refs), 02b (Arabic refs), 19 (our own build) | Done, sourced; apps not run, Google Play unread; our own two apps' analysis pending |
| 03 | Language and voice comparison | 03 | Merged draft v1; sources partly Unverified (Android, in-use behaviour, child-speech accuracy) |
| 04 | Authenticity and accreditation | 04 | Partially verified; superseded text in s7 to be removed (file 32 R-09) |
| 05 | Islamic LLM directory | 05 | Consolidated; partial evidence; gaps explicit |
| 06 | Knowledge source directory | 06 | Consolidated; seerah, fiqh, comparative religion, kids' sources Unverified |
| 07 | Master feature register | 07 | Draft v1, 80 rows; competitor evidence only; needs an "our build" column |
| 08 | Weaknesses and solutions | 08 | Merged draft v1; includes our own build and the High child-safety issue on public Jitsi (O-1) with proposed fix; no code changed |
| 09 | Audience requirements | 09 | Draft v1 (requirements, not evidence of capability) |
| 10 | AI and scholar governance | 10 | Draft v1 framework; Recorded decisions separated from Proposals; board does not exist yet |
| 11 | Country accreditation roadmap | 11 | Partially verified; costs and timelines "not publicly stated" |
| 12 | Gamification strategy | 12 | Partial evidence (search summaries); prizes and gifts out of scope until counsel and board decide |
| 13 | Child safety and privacy | 13, 30 (DPIA draft), 31 (consent text draft) | Partially verified; drafts for counsel |
| 14 | Technical architecture | 14, 23 (offline) | Recommendation for approval; vendors partly Unverified |
| 15 | Business model and cost | 15, 21 (paid-session payments) | Three scenarios; all usage inputs are assumptions; many prices Partially verified |
| 16 | Product roadmap | plan 20 | Proposal awaiting approval |
| 17 | Risks and owner decisions | section 6 and 7 below, 29 (register) | Draft |
| 18 | References | 18 (generated from cited URLs), 29 (register) | Done; inclusion is not verification |

Other Phase 0 outputs: 33 (our own apps feature inventory, from the code, with a verification run), 34 (live-video fix design, for agreement), 35 (board selection criteria, for review), 22 (LMS standards), 24 (curriculum configuration), 26 (Quran Foundation terms analysis), 27 (licence request drafts, NOT sent), 28 (design intake), 29 (research register), 32 (independent review).

**Done since the review (file 32):** the High findings fixed; Medium and Low findings applied across the other files (change logs in each); merged documents 03, 08, 09, 10 and bibliography 18 written. **Not done:** field testing of competitor apps; the independent review has not been repeated on the new documents; the "Our build" evidence in file 07 is now rebuilt from file 33 (our own apps, read from the code, nothing run).

## 4. Release gates (mandatory, not optional)

1. **Authenticity gate:** every religious item has a named source, grade (hadith), reviewer and version; AI cannot publish without human approval; AI cannot fabricate verses, hadith or rulings.
2. **Child safety gate:** no third-party ad SDKs in child accounts, parental consent per country, moderated social features, child-safe AI, no public child identity, no chance-based rewards.
3. **Privacy gate:** audio retention limits, no training on child audio, regional data handling for schools and embassies, deletion on request.
4. **Accessibility gate:** WCAG 2.2 AA tested, Arabic screen-reader labels.
5. **Legal gate:** content licences confirmed in writing for every Quran, tafsir, hadith and audio source used commercially.

## 5. Phasing

The phased plan, vertical slice and Phase 0 backlog are in `docs/plan/20-revised-plan-and-phase-0-backlog.md`. That document supersedes the earlier phasing that was drafted in this file.

## 6. Decisions

**Recorded by the owner (see plan 20 section 7):** structure 2 web + 2 mobile on one shared platform; stack approval only after the feasibility check; light mode only; languages (English, Arabic, then Urdu, then Indonesian and Turkish); madhhab policy (Hanafi, Shafi'i, Maliki, Hanbali side by side; Ja'fari only once Ja'fari scholars are on the board); named multi-madhhab scholarly board appointed by the owner, nothing religious released before it exists; AI scope (explain and cite approved content only; personal fatwa-type questions escalate to a human scholar); digital rewards only until counsel reviews each market; **design direction: the approved Dec 7 emerald Home design, light mode only (Showcase V4 night and sage themes are not used)**; **the public meet.jit.si default for live sessions is treated as a High child-safety issue, with a proposed fix of self-hosted or access-controlled video and guardian-controlled sessions (no code change yet)**; one account with shared XP across both apps; the first slice's Quran text is Tanzil only, behind a flag that stays off in every release; contact with licence holders only for sources the slice or Phase 3 uses and only after the owner approves each message.

**Recorded 2026-12-09 (after file 33):** Phase 0 backlog approved, but Phase 1 waits for owner agreement on the live-video fix design (file 34); Tanzil data added only when Phase 1 starts (verbatim, attribution, checksum; every Bismillah from the data); licence messages stay unsent while the owner reviews them. Verification run: backend 191 of 192 tests passed, 1 skipped, 0 failed; both mobile apps build (file 33).

**Still open:**
1. **Scholarly board membership** and the independent chair (blocks all religious content). Selection criteria drafted for review (file 35).
1a. **Live-video fix design** (file 34): join-flow design confirmed by the owner 2026-12-09; provider not confirmed (leading candidate 8x8 JaaS, fallback Whereby, pending written answers). Release gate: no live-session feature ships until a provider is chosen and counsel has reviewed its DPA. Phase 1 is unblocked (no video in the slice). Whether real children use live sessions today is unknown; the owner treats it as yes (file 34 s9).
2. **Prophet and Companion depiction policy** for kids' stories (board).
3. **First markets, pilot schools, team size, target date** (decision 9; does not block Phase 0).
4. **Approval of each licence request message** in file 27 before anything is sent (the owner is reviewing them; none sent).
5. **Budget inputs** to replace the scenario assumptions in file 15 (decision 9 undecided; every number stays labelled an assumption).
6. **Counsel review** of files 13, 30 and 31, of prizes and gifts per market, and of the chosen live-video provider's data-processing agreement, sub-processor list and terms (child end users, data location, our markets; see file 34 s2).

## 7. Top risks

| Risk | Impact | Mitigation |
|---|---|---|
| Content licences block or revoke access (Quran Foundation revocable; no model-training rights) | High | Licence-by-source register; secure written terms; avoid single-provider dependency |
| AI gives wrong religious guidance | High, reputational | Retrieval-first, abstain, escalate, scholar audit |
| Child voice accuracy low | Medium | No automated scoring for young children until validated; collect consented data |
| No public approval route in KSA, GCC, Pakistan | Medium | Direct markets first; partnerships later |
| Legal gaps in contests, gifts, minors' data | Medium | Counsel per market before any prize pilot |
| Evidence gaps in this pack | Medium | Treated as Unverified; independent review done (file 32); fixes in progress |

## 8. What this pack should not be used to claim

It does not show that any app lacks a feature, only that we did not find it. It does not establish accreditation requirements with cost or timeline for any country. It does not select a technology stack. Treat Partially verified and Unverified items as open questions until checked against primary sources.

## Change log
- 2026-12-09: added finding 11 from file 33 (our own build); file 07 'Our build' column rebuilt; file 33 added to the index.
- 2026-12-09: owner decisions after file 33 recorded; files 34 and 35 added to the index; verification result added.
- 2026-12-09: file 34 join-flow design confirmed; provider status and live-session release gate recorded; counsel list now includes the video provider's DPA.
