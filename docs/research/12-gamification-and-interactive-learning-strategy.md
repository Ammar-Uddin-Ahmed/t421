# 12. Gamification and interactive learning strategy (Task A)

Date of research: 2026-12-09 (all "seen" dates below). Method: web search summaries and page fetches. Most claims come from search-result summaries, not from reading full primary sources, so the default status is **Partially verified**. Status key: Verified = read on the primary source page; Partially verified = reported by a secondary or summarised source; Unverified = not found or not checked. No sign-ups or contact were made. **Least-checked file: it relies mainly on search summaries and unfetched pages; do not quote it externally without a re-check (R-23).**

## 1. Honest scope statement
Coverage is uneven. Evidence was retrieved for: Roblox (safety litigation, DevEx), Duolingo (company blog only), Prodigy (criticism), Kahoot (price), Tarteel/Quranly (price only), and four academic sources. **Not retrieved: Classcraft, Epic!, Khan Academy Kids, Quizizz mechanics, Adnan, and any Quran-app leaderboard evidence. They are marked Unverified below. Nothing in this file should be read as covering them.**

## 2. Evidence table

| Topic | Finding | Source (seen 2026-12-09) | Status |
|---|---|---|---|
| Gamification meta-analysis | Sailer and Homner 2020 (Educ Psychol Rev 32:77-112): overall positive effect (r = .31, 95% CI [.11,.47] reported); cognitive outcomes g = .49 [.30,.69] per one bibliographic record; motivational and behavioural effects "less stable"; game fiction and social interaction moderate behavioural outcomes. Exact per-outcome figures need full-text check. | https://link.springer.com/article/10.1007/s10648-019-09498-w ; https://opus.bibliothek.uni-augsburg.de/opus4/frontdoor/index/index/docId/109056 | Partially verified |
| Negative effect of leaderboards/badges | Hanus and Fox 2015 (Computers & Education 80:152-161): gamified course (leaderboard + badges) vs non-gamified, 16 weeks, about 71 students (university); gamified group less motivated, empowered, satisfied; lower final exam, mediated by intrinsic motivation. Single small adult study. | https://doi.org/10.1016/j.compedu.2014.08.019 (via search summary) | Partially verified |
| Extrinsic rewards | Deci, Koestner and Ryan 1999 (Psych Bulletin), 128 experiments: engagement-, completion- and performance-contingent rewards reduced free-choice intrinsic motivation (d about -0.40, -0.36, -0.28). Contested by Cameron and Pierce. Applies to rewards for tasks already interesting; effect sizes lab-based. | https://pubmed.ncbi.nlm.nih.gov/10589297/ | Verified (abstract-level) |
| Duolingo streak | Company blog: 7-day streak learners 2.4x more likely to return next day (correlational, selection bias); streak/daily-goal A/B test raised share of new daily learners on a streak by 19%. Reports of 10M+ users with 365-day streaks and ~50M DAU (trade press, Feb 2026). No independent learning-outcome evidence found. Engagement is not learning. | https://blog.duolingo.com/improving-the-streak ; https://www.pocketgamer.biz/more-than-10-million-duolingo-users-have-a-365-day-streak | Partially verified (engagement only) |
| Duolingo leaderboards / hearts | No leaderboard-specific study or primary source found. | - | Unverified |
| Prodigy | 2021 complaint to FTC by advocacy groups (CCFC and others) alleging aggressive membership upsell to children and visible have/have-not split; reported 16 membership ads vs 4 math problems in 19 minutes of play; company denies pressuring. Company-commissioned JHU study disputed by NEPC. | https://www.edweek.org/technology/popular-interactive-math-game-prodigy-is-target-of-complaint-to-federal-trade-commission/2021/02 ; https://www.axios.com/2021/02/19/prodigy-math-game-ftc-complaint | Partially verified (allegations, not findings) |
| Roblox litigation | State suits: Louisiana (Aug 2025), Kentucky (Oct 2025), Texas, plus Florida, Iowa, Nebraska, Tennessee reported; settlements Alabama $12.2M and West Virginia $11M (Apr 2026, per Malwarebytes); Roblox denies allegations, rolled out facial age estimation, says it will require it for chat. Allegations in complaints are not court findings. | https://www.malwarebytes.com/blog/news/2026/04/roblox-clamps-down-on-chats-and-age-checks-as-legal-pressure-builds ; https://www.nbcnews.com/tech/tech-news/louisiana-attorney-general-sues-roblox-calling-platform-perfect-place-rcna225144 | Partially verified |
| Roblox creator economy | DevEx 0.0038 USD per Earned Robux after 5 Sep 2025 (30,000 Robux = $114); creators must be 13+; creators earned >$1.5B in 2025; median participant $1,550 (Roblox's own figures). Friend Referral Program is a developer tool announced Mar 2025. | https://create.roblox.com/docs/en-us/production/monetization/developer-exchange.md ; https://about.roblox.com/newsroom/2026/04/roblox-fuels-high-fidelity-games-over-18-players-increases-qualifying-devex-rate-42 | Partially verified |
| Kahoot, Quizizz, Classcraft, Khan Kids, Epic!, Adnan, Tarteel/Quranly leaderboards | Mechanism-level evidence not retrieved. | - | Unverified |

Lessons I will state with the evidence behind them, and no more:
1. Gamification can help, mostly cognitive outcomes, with unstable motivational effects (Sailer and Homner). Social interaction and fiction help behavioural outcomes. Design matters more than "adding points".
2. Leaderboards and rewards can backfire (Hanus and Fox; Deci et al.), especially on those at the bottom. Evidence on children is thin in what I retrieved. Treat this as a risk, not a settled finding.
3. Streak mechanics raise return rate; independent evidence that they raise learning is absent in what I found.
4. Roblox shows the failure mode: open chat plus weak age assurance plus a creator economy that includes minors. Allegations are many; outcomes are still partly pending.
5. Prodigy shows the monetisation failure mode: children seeing paywalled status items in a learning game.

## 3. Proposed safe, authentic adaptation (design proposal, not evidence)
Principles: no open chat between children; no public child profiles; adult-controlled social graph; learning-outcome-gated progress; no cash or chance rewards for minors.

| Mechanism | Safe design |
|---|---|
| Friend / cousin / classmate referral | Referral is parent-to-parent or teacher-to-class via invite link or code. A child never searches for or messages strangers. Reward goes to the family or class as learning benefits (extra lesson credit, class resources), not cash. No per-child leaderboard of referrers. |
| Private groups | Class, family and cousin groups created by a teacher or guardian. Fixed-phrase or pre-moderated messages for under-13s; no direct messages; no media upload; AI and human moderation; report button; audit log. |
| School-vs-school competition | Aggregate team scores only (school or class, never named children); participation-weighted so small schools are not shut out; time-boxed; shared goals (collective progress) alongside rank. |
| Family challenges | Weekly shared goal (e.g. family recites X pages); cooperative, with no ranking against other families. |
| Ramadan challenges | Cooperative, opt-in, private by default; completion and consistency rather than volume (avoid "most pages" races). Cannot imply reward-for-worship counting. |
| Quran memorisation competitions | Run as scholar-supervised events judged by qualified human examiners on tajweed and accuracy, not on app speed. The fatwa pages cited in section 4 (IslamQA, SeekersGuidance, IslamWeb; titles and summaries read, full text not) treat some competition formats as permissible, and scholars differ on prizes for mere completion and on paid entry. Digital recognition only for now (prizes are out of scope, section 9). Obtain a scholar ruling for the specific format. |
| Tournaments | Quiz tournaments on knowledge (Arabic vocabulary, seerah, fiqh basics) with tiering by level so beginners compete with beginners; opt-in for children via guardian. |
| Physical gifts | Moved to section 9: out of scope until counsel and the board decide. Digital rewards only. |

## 4. Prohibitions (proposed)
- No loot boxes, spins, mystery rewards, or paid-entry prize draws (gambling-like; the IslamQA page https://islamqa.info/en/answers/138652, seen 2026-12-09, Partially verified, is cited for the view that maysir is prohibited and that competitions are allowed only when payment is not two-way; other scholars may differ and the full text was not read).
- No streak-loss shame, fake urgency, countdown timers, guilt notifications, or "hearts" that block learning for children; streak freeze or grace by default.
- No monetising child attention (ads to under-18s, selling data, selling status items visible to peers).
- No cash payouts or creator-economy monetisation for minors; no minor-created public content.
- No public ranking of individual children; no public display of recitation scores.
- Riya (ostentation): Quran and worship achievements should not be broadcast competitively. Make leaderboards opt-in, private by default, and offer personal-best and cooperative modes. This is a design response; I did not retrieve a scholarly source specific to app leaderboards. Status: **Unverified; needs scholar review**.
- Hasanat counting: I found no retrievable source on the controversy. Recommend not showing "hasanat earned" numbers (reward claims in the unseen are not for an app to quantify). Status: **Unverified; scholar review required**.
- Fatwa views on prizes: https://islamqa.info/en/156560 ; https://seekersguidance.org/answers/hanafi-fiqh/is-it-permissible-to-accept-prizes-for-a-quran-competition/ ; https://islamweb.net/en/fatwa/83439 (seen 2026-12-09; scholars differ). Status: Partially verified.

## 5. Legal constraints at high level (not legal advice)
- US COPPA amended rule: effective 23 Jun 2025, compliance deadline 22 Apr 2026 for most operators; adds written security programme, expanded consent methods, biometric identifiers (voiceprints, faceprints) as personal information. Relevant to recitation voice data from under-13s. https://www.federalregister.gov/documents/2025/04/22/2025-05904/childrens-online-privacy-protection-rule (seen 2026-12-09). Partially verified.
- Saudi PDPL in force 14 Sep 2023 (SDAIA). No age threshold was found in the Executive Regulations as summarised by Bird & Bird (file 13); some secondary sources say under 13 (this source among them); the Arabic text has not been read. SDAIA opened consultation on amended implementing regulations on 6 Oct 2026. https://chambers.com/practice-guides/guides/data-protection-privacy-2026/saudi-arabia/law-and-practice (seen 2026-12-09). Unverified for children specifics.
- Sweepstakes, skill contests, minors' prizes, shipping gifts: **not researched (searches returned nothing on it). Unverified.** General principle to be confirmed by counsel in each market: a contest of skill with no entry fee and no chance element is the lowest-risk form; paid entry plus chance is gambling or lottery; minors typically need guardian consent; Saudi Ministry of Commerce contest permit rules were not found. Local counsel must confirm for KSA, UAE, UK, US states, EU.

## 6. Evaluation metrics (learning-outcome-focused)
Primary (learning): pre/post assessed gains on validated or teacher-rated rubrics (tajweed accuracy by human examiner agreement, vocabulary retention at 30 and 90 days, delayed recall); proportion reaching mastery thresholds; transfer to unseen tasks.
Secondary (behaviour): spaced-practice adherence (days practised per week), session completion, return after a missed week.
Motivation and wellbeing: short intrinsic-motivation survey (e.g. validated interest/enjoyment items), anxiety or pressure items, opt-out rate from leaderboards.
Safety and equity: reports per 1,000 messages, moderation time to action, outcome gaps by school, gender and device.
Guardrails: do not use DAU or streak length as a success metric on its own. Run randomised or staggered rollout comparisons (leaderboard vs no leaderboard vs cooperative) per age band; pre-register the outcomes. Target effect sizes are not set here because no defensible baseline was retrieved.

## 7. Gaps and next steps
Retrieve primary sources for Duolingo leaderboards, Classcraft (discontinued status not checked), Khan Academy Kids, Epic!, Kahoot learning-effect studies, and any Quran-app leaderboard or hasanat discussions; commission scholar review; commission legal memo on contests per market.

## References
See inline URLs. All seen 2026-12-09.


## ADDENDUM (gap closure, 2026-12-09)

### A. Evidence retrieved for previously missing items
| Item | Finding | Source | Status |
|---|---|---|---|
| Classcraft | Not rigorously tested in an RCT per the IES grant page; IES funded an initial efficacy study (published results not found). Independent LEANLAB 2021 work is correlational (teacher self-efficacy, discipline referrals); an Italian qualitative study found engagement benefits (descriptive). HMH announced discontinuation of classic Classcraft in early 2024 (petition page; reason from a blog is unverified). | https://ies.ed.gov/use-work/awards/initial-efficacy-study-classcraft-gamified-approach-classroom-management ; https://www.leanlabeducation.org/s/Classcraft-Report-2021.pdf ; https://www.change.org/p/urge-houghton-mifflin-harcourt-to-retain-classcraft-in-its-current-form | Partially verified |
| Khan Academy Kids | One small RCT: 50 preschoolers from high-poverty families, 10 weeks, UMass Amherst (D. Arnold), improved pre-literacy (34th to 47th percentile among those using it at least an hour per week); funded by Overdeck Family Foundation; published in Journal of Children and Media per Khan. Small sample, mechanism unknown. Reported via UMass and EdWeek, not the Khan blog alone. | https://www.umass.edu/news/article/new-educational-app-shows-promise ; https://www.edweek.org/leadership/khan-app-boosted-early-literacy-parent-teaching-in-small-trial/2020/05 | Partially verified |
| Epic! | Search returned nothing on efficacy or mechanics. | - | Unverified |
| Duolingo leaderboards | Independent: an Essex-hosted study (2025-26) found competitive orientation predicted autonomy, motivation and engagement in a learner survey, cooperative only engagement; Jabbari et al. note leaderboards may cause anxiety in some learners; a Learning at Scale qualitative study of Duolingo forums examines "gamification misuse" and well-being; anecdotal reports of top-league anxiety. Company says leaderboards tested in 2018 with positive results (vendor claim). All are perception or survey data, not learning outcomes. | https://repository.essex.ac.uk/43461/1/s10212-026-01157-3.pdf ; https://arxiv.org/pdf/2203.16175.pdf ; https://blog.duolingo.com/duolingo-leagues-leaderboards/ | Partially verified |
| Duolingo hearts | No source found after three searches. | - | Unverified |
| Quranly | App Store release notes list streak and leaderboard features; a third-party listing describes a private friends/family weekly leaderboard; user reviews complain streak resets to zero and ask for flexibility (e.g. freeze). Monthly plan about $4.99 in US store per listing. | https://apps.apple.com/app/id1559233786 ; https://www.itechguides.com/products/quranly/ | Partially verified (low authority) |
| Tarteel, Adnan leaderboards | Nothing found. | - | Unverified |

Implication unchanged and strengthened: streak rigidity is a documented user complaint in a Quran app, supporting default grace days and freeze.

### B. Prize, contest and sweepstakes law for minors (research only; prizes are OUT OF SCOPE until counsel and the board decide; high level; NOT legal advice)
- General distinction (all markets): contests of genuine skill with no purchase or entry fee are lowest risk; chance plus consideration (payment or purchase) is a lottery or gambling.
- UK: the Gambling Commission says free draws and prize competitions are not regulated gambling if they meet exemption conditions, otherwise the organiser may be running an illegal lottery; skill, knowledge or judgement must be genuine; a free entry route must be genuine. Voluntary code for prize draw operators updated 28 Apr 2026. I found nothing on under-16 entrants. https://www.gamblingcommission.gov.uk/public-and-players/guide/page/free-draws-and-prize-competitions ; https://www.gov.uk/government/publications/voluntary-code-of-good-practice-for-prize-draw-operators/voluntary-code-of-good-practice-for-prize-draw-operators . Partially verified. Counsel needed (also ASA/CAP code, UK GDPR children's code).
- US: federal and state rules apply; NY and FL require registration and bonding for sweepstakes with prizes over $5,000 (vendor and law-firm sources; Florida has a nonprofit carve-out); other states vary (e.g. Rhode Island); minors typically need guardian consent and many sponsors exclude them; official rules needed. Sources are secondary and some dated. https://insightplus.bakermckenzie.com/bm/international-commercial-trade/united-states-compliance-essentials-for-organizing-legal-giveaways-sweepstakes-and-contests ; https://jdsupra.com/legalnews/sweepstakes-registration-and-bonding-3979270 . Partially verified. Counsel needed. COPPA (see section 5) governs data from under-13s.
- UAE: gambling is broadly prohibited with severe penalties (law-firm source: up to 10 years and at least AED 100,000 fine); competitions and raffles need prior permission from the relevant regulator (Dubai DET, formerly DED); raffle tickets may not be sold for cash; 2020 article says Dubai permits were under review, so status is uncertain. https://www.tamimi.com/law-update-articles/promotional-activities-in-dubai ; https://www.tamimi.com/law-update-articles/whats-the-bet-that-gambling-is-prohibited-in-the-uae/ . Partially verified (dated). Counsel and regulator confirmation needed; nothing found on minors.
- KSA: a 2014 Ministry of Commerce statement treats requiring purchase to enter a contest as a lottery violation; another source says contests must be under ministry supervision and prizes may not include travel outside KSA. Nothing found on minors or current rules. https://mc.gov.sa/en/mediacenter/News/Pages/29-6-2014.aspx . Partially verified, dated. Counsel and ministry confirmation needed; also Sharia review for maysir.
- Shipping gifts to minors: no sourced rules found (data minimisation, address collection from children under COPPA/PDPL, customs for cross-border). Unverified. Recommended default remains delivery to school or guardian.

## 9. Out of scope until counsel and the board decide
Owner policy: digital rewards only until counsel has reviewed each market. Parked, not planned: physical gifts, prizes and prize-bearing tournaments, shipping to minors. Earlier text suggested books, Quran copies and stationery; that is withdrawn. Quran copies must not be used as rewards, and rewards must not attach to Quran text. Delivery to school or guardian remains the default if this is ever reopened. The legal notes in section B are research only.

## Change log
- 2026-12-09 (R-05, R-08, R-23): Saudi wording aligned with file 13; fiqh statements attributed to the cited fatwa pages with 'scholars differ'; physical gifts and prizes moved to section 9 (out of scope); evidence caveat added at top. Statuses unchanged.
