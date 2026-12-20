# 15. Business model and cost feasibility (P0-11)

Research date: 2026-12-09. Every number below is tagged **[SOURCED]** (official URL, seen 2026-12-09) or **[ASSUMPTION]** (owner-editable input, not a fact). Evidence status where a source was read through a fetch tool that summarises pages: "Partially verified". "Unverified" means three attempts failed or no primary source was reached. USD only; EUR treated as roughly USD for order-of-magnitude hosting estimates [ASSUMPTION]; SAR peg not applied.

The owner has not chosen markets, pilot schools, team size or launch date. The three scenarios are therefore defined purely by explicit inputs, not forecasts.

## 1. Revenue model options
| Stream | Description | Benchmarks found |
|---|---|---|
| Free individual tier | Core lessons, limited AI/voice quota | Tarteel: free follow-along, listening, search; AI features in Premium (App Store listing) |
| Premium individual | AI tutor, pronunciation feedback, unlimited practice | Tarteel US App Store $12.99/month, $99/year (a second listing shows $19.99/$239.99; varies strongly by country). Quranly (Pakistan App Store) Rs 190/month, Rs 2,000/year. https://apps.apple.com/us/app/-/id1391009396 ; https://apps.apple.com/pk/app/quranly/id1559233786 . Partially verified |
| Family plan | 3-5 child profiles under one guardian | No benchmark for Quran/Arabic apps. Unverified. Prodigy parent plans are per child (see below) |
| School/institution licence | Per teacher or per student | Kahoot (https://kahoot.com/schools/plans): individual per-teacher tiers $36/$108/$144/$228 per year; Team/School/District by quote. Verified from official page. IXL (https://www.ixl.com/membership): no public classroom/school prices. Verified. Prodigy: official page 404; search summaries show parent plans $9.95/$14.95/$19.95 monthly per child, conflicting with older pages. Partially verified. Quizizz/Wayground: pricing page 404. Unverified. Duolingo for Schools free for teachers (Duolingo blog 2016/2021, dated). Partially verified |
| Government/board partnership | Per-student or per-seat annual, tender-based | No public benchmark. Unverified |
| Paid human sessions (marketplace) | Platform commission on tutor lessons | Preply: 33% falling to 18% with hours taught; 100% on trial lesson (https://help.preply.com/en/articles/4171383). italki: older 15%, reports of about 21% not confirmed on italki's terms (https://support.italki.com/hc/en-us/articles/206352068). Partially verified. Payments design in file 21 |
| Sponsorship / scholarship / waqf | Donor-funded seats | No financial benchmark. Needs registered charity or fiduciary structure and a Sharia-compliance opinion. Unverified |
| Competition funding | OUT OF SCOPE until counsel and the board decide (digital rewards only; no prizes funded) | See research/12-gamification-and-interactive-learning-strategy.md section 9 |

## 2. Price inputs (all seen 2026-12-09)
### 2.1 LLM tokens [SOURCED]
- Anthropic, https://platform.claude.com/docs/en/about-claude/pricing (Verified): Haiku 5.5 $0.10 in / $0.50 out per MTok (cache hit $0.01); Sonnet 5.5 $2 / $10 (cache hit $0.10); Opus 5.5 $4 / $20; Batch API 50% off. Haiku 5.5 doubles the price for prompts over 100k tokens (per file 32; the model's prompts are far smaller, so not applied). The newer tokenizer yields about 30% more tokens for the same text; Arabic token ratio not measured.
- OpenAI, https://developers.openai.com/api/docs/pricing (Partially verified): gpt-6-luna $0.10 / $0.50; gpt-5.4 $2.50 / $15; gpt-5.4-nano $0.20 / $1.25.
- Google Gemini API, https://aistudio.google.com/docs/pricing (Partially verified): 2.5 Flash-Lite $0.10 / $0.40; 3.1 Flash-Lite $0.25 / $1.50; 3.1 Pro Preview $2.00 / $12.00. 3.8 Flash price doubles on 1 Jan 2027.

### 2.2 Speech
- OpenAI gpt-transcribe $0.0045/min; tts-1 $15 per 1M characters (https://developers.openai.com/api/docs/pricing; Partially verified) [SOURCED].
- Gemini 3.5 Transcribe $0.003/min (aistudio.google.com/docs/pricing; Partially verified) [SOURCED].
- ElevenLabs (https://elevenlabs.io/pricing/api; Partially verified): TTS $0.08 per 1K characters (v2-v4) or $0.04 (Turbo/Flash); STT $0.20/hour batch [SOURCED]. Arabic quality not assessed.
- Azure retail price API (https://prices.azure.com/api/retail/prices, West Europe): S1 STT $1.00/hour; Neural TTS $15 per 1M characters; Neural HD $22 per 1M [SOURCED, Partially verified]. Pronunciation assessment: the pricing page says it is charged as standard STT plus an enhanced add-on per hour, but amounts are masked ("$-") and an API filter returned no items on the third attempt (2026-12-09). **Rate Unverified.**
- Google Cloud Speech-to-Text and Text-to-Speech pricing pages (cloud.google.com/speech-to-text/pricing, cloud.google.com/text-to-speech/pricing): page body never rendered across four attempts including a `?hl=en` variant. **Unverified.** Only Gemini API speech rates above are verified for Google.
- Tajweed/recitation assessment: not a commodity API; vendor cost Unverified and **excluded from the model** (add as a line when a vendor is chosen). Under amended COPPA child voiceprints are personal information (research/13-child-safety-privacy-framework.md).

### 2.3 Video
- Daily, https://www.daily.co/pricing/video-sdk/ (Partially verified): $0.004 per participant-minute video falling to $0.0015 at top volume; 10,000 free minutes/month; recording $0.01349/min [SOURCED]. The model uses $0.004 with no volume discount, so large-scale video cost is an upper bound.
- Agora, https://www.agora.io/en/pricing/ (Partially verified): $0.59 per 1,000 minutes, 10,000 free [SOURCED].
- 8x8 JaaS, https://developer.8x8.com/jaas/docs/faq (fetched; Partially verified): free developer tier up to 25 MAU; overage $0.99 per MAU; recording $0.01/min; each device counts as a separate MAU; plan price list is on a separate page that needs a login (not reached). Earlier search summaries ($99/300 MAU, $499) are consistent only with an FAQ example; plan prices **Unverified at primary level**.
- Zoom Video SDK pricing: page 404 on one attempt; two further search/fetch attempts not completed. **Unverified.**
- Jitsi self-hosted: cost is servers plus TURN bandwidth plus engineering time; not sourced. CORRECTION (R-06): the repo default is NOT self-hosted; `backend/config/lisan.php` sets `'jitsi_domain' => env('JITSI_DOMAIN','meet.jit.si')` (lines 78-80, read 2026-12-09), the public instance. Child sessions must not use it (file 13 gate D).

### 2.4 Hosting [SOURCED floor prices, Hetzner]
- Hetzner Cloud https://www.hetzner.com/cloud/ : from EUR 5.49/month (Regular) and EUR 36.99/month (General Purpose dedicated vCPU), excl. VAT; specs not on the page.
- Hetzner Object Storage https://www.hetzner.com/storage/object-storage/ : base EUR 6.49/month including 1 TB storage and 1 TB egress; extra storage EUR 0.0087 per TB-hour (about EUR 6.47 per TB-month, computed = 0.0087 x 744); ingress and S3 calls free. The extra-egress line was ambiguous on the page, so egress overage is an [ASSUMPTION] of $1 per TB.
- KSA data-residency hosting, managed PostgreSQL, CDN: not sourced. **Unverified**; needs an infra quote.

### 2.5 Store commissions
- Apple, https://developer.apple.com/app-store/small-business-program/ : 15% under the Small Business Program (up to $1M prior-year proceeds); 10% for subscriptions after year one noted on the page; standard rate not stated there. Partially verified [SOURCED].
- Google Play, https://support.google.com/googleplay/android-developer/answer/112622 : US, UK, EEA (rollout 30 Jun 2026), Australia, Japan (30 Sep 2026): auto-renewing subscriptions 10% plus 5% billing fee; other transactions 20-25% plus 5% (20% vs 25% depends on new vs existing installs per file 32; the model does not split them). Other markets: subscriptions 15%. Partially verified [SOURCED].
- Blended store fee used in model: 15% on the share of premium revenue bought in-app [ASSUMPTION, anchored on the figures above].

### 2.6 Human cost
- Scholar review rate $25 per reviewer-hour [ASSUMPTION]; no public benchmark retrieved. Owner input.

## 3. Scenario definitions (all inputs are assumptions)
| Input | Symbol | Small | Medium | Large |
|---|---|---|---|---|
| Monthly active learners | N | 500 [ASSUMPTION] | 10,000 [ASSUMPTION] | 100,000 [ASSUMPTION] |
| Share of children (under 13) | c | 30% [ASSUMPTION] | 40% [ASSUMPTION] | 50% [ASSUMPTION] |
| AI turns per learner per month | t | 40 [ASSUMPTION] | 60 [ASSUMPTION] | 80 [ASSUMPTION] |
| STT minutes per learner per month | m | 20 [ASSUMPTION] | 30 [ASSUMPTION] | 40 [ASSUMPTION] |
| TTS characters per learner per month | k | 20,000 [ASSUMPTION] | 30,000 [ASSUMPTION] | 40,000 [ASSUMPTION] |
| Live-class participant-minutes per learner per month | v | 30 [ASSUMPTION] | 60 [ASSUMPTION] | 90 [ASSUMPTION] |
| Share of learners buying paid human sessions | p | 5% [ASSUMPTION] | 5% [ASSUMPTION] | 4% [ASSUMPTION] |
| Paid sessions per buyer per month (45 min, 1:1) | s | 2 [ASSUMPTION] | 2 [ASSUMPTION] | 2 [ASSUMPTION] |
| Scholar review hours per month (all passes) | H | 40 [ASSUMPTION] | 200 [ASSUMPTION] | 1,000 [ASSUMPTION] |
| Storage / egress (TB) | | 0.2 / 1 [ASSUMPTION] | 2 / 10 [ASSUMPTION] | 20 / 100 [ASSUMPTION] |
| Cloud servers (General Purpose class) | S | 3 [ASSUMPTION] | 8 [ASSUMPTION] | 30 [ASSUMPTION] |
| Premium share / net ARPU per premium learner-month | | 10% / $6 | 8% / $6 | 6% / $6 (all [ASSUMPTION]) |

Shared assumptions [ASSUMPTION]: per turn 2,000 uncached + 4,000 cached input tokens and 400 output tokens; 80% of turns on Haiku 5.5, 20% on Sonnet 5.5; moderation/judge overhead multiplier 1.5 for adults and 2.0 for children; paid session price $15, platform fee 20%, gateway fee 2.5% (third-party estimate only; Moyasar publishes no rate). Not modelled: content production, tajweed vendor, support staff, engineering salaries, legal, marketing.

## 4. Formulas (change the inputs above)
1. Cost per turn, Haiku = (2,000 x 0.10 + 4,000 x 0.01 + 400 x 0.50)/1e6 = $0.00044. Sonnet = (2,000 x 2 + 4,000 x 0.10 + 400 x 10)/1e6 = $0.0084. Blended = 0.8 x 0.00044 + 0.2 x 0.0084 = $0.002032.
2. Overhead multiplier M = c x 2.0 + (1 - c) x 1.5 (S 1.65, M 1.70, L 1.75).
3. AI per learner = t x 0.002032 x M.
4. Speech per learner = m x 0.0045 + k x 15 / 1e6.
5. Live total = max(0, N x v - 10,000) x 0.004 (first 10,000 free; no volume discount).
6. Session video per learner = p x s x (2 x 45 x 0.004) = p x s x 0.36.
7. Review per learner = H x 25 / N.
8. Hosting total = S x 36.99 + 6.49 + 6.47 x max(0, storage TB - 1) + 1 x max(0, egress TB - 1); divide by N.
9. Monthly cost = N x (sum of per-learner lines). Marketplace margin per session = 15 x 0.20 - 15 x 0.025 - 0.36 = $2.265 (teacher payout is pass-through, not a cost).
10. Net premium revenue = N x premium share x ARPU x (1 - 0.70 x 0.15), where 0.70 is the in-app (store-billed) share of premium revenue and 0.15 the average store fee, both [ASSUMPTION] added to the inputs here (R-12; not in the table above); gap = monthly cost - net premium revenue - marketplace margin.

## 5. Results: cost per learner per month (USD, computed from the formulas; inherits the tags of its inputs, so all ASSUMPTION-based)
| Line | Small | Medium | Large |
|---|---|---|---|
| AI tokens | 0.13 | 0.21 | 0.28 |
| Speech (STT + TTS) | 0.39 | 0.59 | 0.78 |
| Live classes | 0.04 | 0.24 | 0.36 (upper bound) |
| Paid-session video | 0.04 | 0.04 | 0.03 |
| Scholar review | 2.00 | 0.50 | 0.25 |
| Hosting | 0.23 | 0.03 | 0.01 |
| **Total** | **2.84** | **1.60** | **1.72** |
| Monthly total | about $1,420 | about $16,000 | about $171,700 |
| Dominant drivers | scholar review (70%), speech | speech (37%), review (31%) | speech (45%), live video (21%) |
| Net premium revenue + marketplace margin per month | about $380 | about $6,560 | about $50,340 |
| Gap to cover (institutional licences, sponsorship, higher ARPU) | about $1,040 | about $9,440 | about $121,360 |

Findings (modelling results, not verified facts): (a) at small scale a fixed scholar-review workload dominates and per-learner cost is highest; (b) at medium and large scale speech (TTS characters in particular) and live video dominate, not LLM tokens (AI is about 5-17% of cost, recomputed from the table above: Small 4.7% = 0.134/2.835, Medium 13% = 0.207/1.596, Large 16.6% = 0.285/1.716); (c) caching TTS for fixed lesson content and using Gemini/other cheaper STT could cut speech materially; (d) on these assumptions premium subscriptions alone do not cover costs, so institutional or sponsored revenue is required. Re-pull all prices before a board decision.

## 6. Risks and gaps
Price parity across markets; tender cycles; waqf legal structure; school benchmarks mostly secondary; no tajweed vendor cost; no KSA-resident hosting quote; Google, Azure pronunciation and Zoom prices Unverified.

## Change log (2026-12-09)
- Replaced the single illustrative calculation and the ADDENDUM with one consolidated document; removed superseded rows (kahoot per-host, old Jitsi line, store-fee "unverified" line, "hosting not retrieved").
- Added Small/Medium/Large scenarios with tagged inputs, formulas, results table and cost drivers.
- Newly sourced: Hetzner Object Storage prices; 8x8 JaaS FAQ (25 MAU free, $0.99 overage, $0.01/min recording); Google Play fee table updated with 2026 rollout dates and per-market rates; Apple 10% subscription-after-year-one note.
- Still Unverified after retries: Google Cloud STT/TTS (four attempts), Azure pronunciation assessment (three attempts), Zoom Video SDK, JaaS plan prices, KSA hosting, tajweed vendor cost, family-plan and school benchmarks.
- Corrected: earlier "$0.00044 x 20 sessions" style estimates are replaced by the formulas in section 4; the claim that humans dominate cost is now a computed result that depends on the review rate assumption.

- 2026-12-09 (R-03, R-06, R-08, R-12, R-14): AI share range corrected to about 5-17% with the three values shown; Jitsi default corrected to public meet.jit.si; prizes funding marked out of scope; 70% in-app share labelled as an assumption; over-100k Haiku tier and Play 20/25% notes added; cross-references given as paths. Statuses unchanged.
