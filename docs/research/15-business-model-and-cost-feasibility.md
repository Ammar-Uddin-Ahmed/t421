# 15. Business model and cost feasibility (Task B)

Research date: 2026-12-09. Status key as in file 12. Prices change; every number is "as shown on the date seen". Local currency: SAR conversion not applied; USD figures only (assume 1 USD = 3.75 SAR, a long-standing peg, **Unverified in this run**).

## 1. Revenue model options
| Stream | Description | Benchmarks found |
|---|---|---|
| Free individual tier | Core lessons, limited AI/voice quota | Tarteel: free recitation follow-along, listening, search; AI features in Premium |
| Premium individual | AI tutor, pronunciation feedback, unlimited practice | Tarteel US App Store: $12.99/month, $99/year (a second listing shows $19.99/$239.99; prices vary strongly by country, e.g. KRW 19,000/149,000). Quranly (Pakistan App Store): Rs 190/month, Rs 2,000/year, lifetime Rs 3,000 and Rs 49,900. https://apps.apple.com/us/app/-/id1391009396 ; https://apps.apple.com/pk/app/quranly/id1559233786 (seen 2026-12-09). Partially verified (search summaries) |
| Family plan | 3-5 child profiles under one guardian account | No benchmark retrieved. Unverified |
| School/institution licence | Per teacher or per student | CORRECTED after reading the official page: kahoot.com/schools/plans lists only individual per-teacher tiers (Bronze $36/yr, Silver $108/yr, Gold $144/yr, One $228/yr billed annually) and says Team, School and District plans are by personalised quote. The earlier per-host school figures came from search summaries and are NOT verified. IXL: official membership page shows no prices; classroom and school are by quote. Duolingo for Schools: described as free for teachers (Duolingo blog 2016/2021, dated). Wayground/Quizizz and Prodigy school prices: Unverified (see addendum) |
| Government/board partnership | Ministry or board licence, per-student or per-seat annual, often tender-based | No public benchmark retrieved. Unverified |
| Paid human sessions (marketplace) | Platform commission on tutor lessons | Preply: commission 33% falling to 18% with hours taught; 100% on the trial lesson (official help page): https://help.preply.com/en/articles/4171383 . italki: older 15%; reports of about 21% on single lessons in 2026, not confirmed on italki's own terms: https://support.italki.com/hc/en-us/articles/206352068 (seen 2026-12-09). Partially verified |
| Sponsorship / scholarship / waqf | Donor-funded seats for schools or learners; sponsor-a-learner | No financial benchmark retrieved. Requires a registered charity or fiduciary structure and a Sharia-compliance opinion. Unverified |
| Competition funding | Sponsors fund prizes; no entry fees for minors | See file 12 for legal and fiqh constraints |

## 2. Operating cost drivers (public price lists, seen 2026-12-09)
### LLM tokens
Source: https://platform.claude.com/docs/en/about-claude/pricing (read in full; Verified for the date):
- Claude Haiku 5.5 (prompts up to 100k tokens): $0.10/MTok in, $0.50/MTok out; cache hit $0.01.
- Claude Sonnet 5.5: $2 in / $10 out; cache hit $0.10. Opus 5.5: $4 / $20.
- Batch API 50% off. 4.7+ tokenizer yields about 30% more tokens for the same text (matters for Arabic budget; Arabic token ratios not measured by me).
OpenAI (https://developers.openai.com/api/docs/pricing, via fetch summary; Partially verified): gpt-6-luna $0.10 in / $0.50 out; gpt-5.4-nano $0.20 / $1.25; gpt-5.4 $2.50 / $15.
Formula: cost per AI session = (T_in x P_in + T_out x P_out) / 1,000,000, with cache reads substituted for cached input.
Illustrative (assumption: 6,000 input tokens incl. 4,000 cached RAG/system context, 400 output tokens per turn, 10 turns per session):
- Haiku 5.5: per turn = (2,000 x 0.10 + 4,000 x 0.01 + 400 x 0.50)/1e6 = $0.00044; session = about $0.0044.
- Sonnet 5.5: per turn = (2,000 x 2 + 4,000 x 0.10 + 400 x 10)/1e6 = $0.0084; session = about $0.084.
At 1 premium learner doing 20 sessions/month: about $0.09 (Haiku) to $1.70 (Sonnet) per month before retrieval, moderation, evaluation overhead. **These are assumption-based estimates, not measurements.** Add a multiplier (1.3-2x suggested, assumption) for moderation and judge-model passes.

### Speech
- OpenAI transcription: gpt-4o-transcribe about $0.006/min; gpt-transcribe about $0.0045/min; TTS tts-1 $15 and tts-1-hd $30 per 1M characters (same fetch; Partially verified).
- Azure Speech: structure confirmed (per hour STT, per 1M chars neural TTS, pronunciation assessment charged as standard STT plus enhanced add-on), but dollar amounts were blank in the fetched copy; free tier F0 0.5M TTS characters and 5 STT hours/month. https://azure.microsoft.com/en-us/pricing/details/cognitive-services/speech-services/ . Rates Unverified.
- Google Cloud TTS: page did not render; rates **Unverified**.
- Note: Arabic Quranic recitation assessment (tajweed) is not a standard commodity API; needs a specialised model or vendor. Cost Unverified. Under amended COPPA, child voiceprints are personal information (file 12).
Formula: voice cost per learner-month = minutes x STT rate + characters x TTS rate/1e6. Example at 60 min STT and 100k TTS characters: 60 x 0.006 + 0.1 x 15 = $0.36 + $1.50 = about $1.86 (tts-1 rate; assumption on usage).

### Video sessions
- Daily: 10,000 free participant-minutes/month; $0.004 per participant-minute (video) falling to $0.0015 at the top volume tier; audio-only $0.00099 falling to $0.00036; cloud recording $0.01349 per recorded minute plus $0.003/min storage; transcription $0.0059 per unmuted participant minute. https://www.daily.co/pricing/video-sdk/ (seen 2026-12-09). Partially verified (fetch summary).
- Agora RTC: $0.59 per 1,000 minutes ($0.00059/min), first 10,000 minutes/month free. https://www.agora.io/en/pricing/ . Partially verified. (Agora rates differ by resolution; not confirmed.)
- Jitsi: current stack uses self-hosted Jitsi (per doc 04); JaaS pricing page would not load; Zoom Video SDK pricing not retrieved. Unverified. Self-hosting cost = servers plus TURN bandwidth plus engineering time; not estimated.
Formula: session cost = participants x minutes x rate. A 1:1 45-minute session at $0.004 = 2 x 45 x 0.004 = $0.36; a 20-student class 60 minutes = 21 x 60 x 0.004 = $5.04 (before free tier and recording).

### Hosting, scholar review, content
- Hosting (Laravel, PostgreSQL, Reverb, object storage, CDN): no price list was retrieved. Unverified. Treat as a line to be quoted by the infra team.
- Scholar review time: no public benchmark retrieved. Formula: reviewed items per month x minutes per item / 60 x hourly rate x number of review passes (two-scholar sign-off suggested). Rates and throughput are owner inputs.
- Content production: formula = lessons x (script + recording + review + localisation) hours x blended hourly rate. No benchmark retrieved. Unverified.

## 3. Unit-economics skeleton (all inputs are placeholders until the owner provides them)
Premium contribution per learner-month = ARPU x (1 - store fee) - AI cost - voice cost - video cost - support. Store fee: Apple/Google commission rates (commonly 15-30%) were not re-verified here; **Unverified**. Break-even premium conversion = fixed costs / (learners x contribution per premium learner). Marketplace take = commission x GMV; compare Preply 18-33% above.
Because Haiku-class AI sessions cost cents and video minutes cost cents, the dominant variable costs are likely human scholar and teacher time and content, not model tokens. That statement is a modelling inference from the figures above, not a verified fact.

## 4. Risks and gaps
Currency and price parity (Tarteel's own reviewers complain about price outside Gulf/West); government tender cycles; waqf legal structure; school price benchmarks mostly secondary; Duolingo, Quizizz, Prodigy, IXL per-student numbers missing. Re-pull all price lists before any board decision; they are dated 2026-12-09.

## References
Listed inline. All seen 2026-12-09.


## ADDENDUM (gap closure, 2026-12-09). Supersedes earlier text where they differ.

### A. LLM prices from official pages (page fetched; fetch tool summarises, so Partially verified unless noted)
| Provider | Source | Prices (USD per 1M tokens) | Status |
|---|---|---|---|
| Anthropic | https://platform.claude.com/docs/en/about-claude/pricing (full page returned) | Haiku 5.5 $0.10 in / $0.50 out (cache hit $0.01); Sonnet 5.5 $2 / $10 (cache hit $0.10); Opus 5.5 $4 / $20; Haiku 4.5 $1 / $5; Batch 50% off | Verified |
| OpenAI | https://developers.openai.com/api/docs/pricing | gpt-6-luna $0.10 in / $0.01 cached / $0.50 out; gpt-5.4 $2.50 / $0.25 / $15; gpt-5.4-nano $0.20 / $0.02 / $1.25 (Standard tier) | Partially verified |
| Google Gemini API | https://aistudio.google.com/docs/pricing (redirect from ai.google.dev; first 100k chars read) | Gemini 2.5 Flash-Lite $0.10 in / $0.40 out; 3.5 Flash-Lite $0.30 / $2.50; 3.1 Flash-Lite $0.25 / $1.50; 3 Flash Preview $0.50 / $3.00; 3.1 Pro Preview $2.00 / $12.00 (up to 200k); Gemini 4 Hydrogen $1.50 / $7.50. 3.8 Flash price doubles on 1 Jan 2027 | Partially verified |
Note: the earlier formula example used Anthropic rates; its arithmetic stands but rests on my assumed token counts (assumption).

### B. Speech (official pages)
- ElevenLabs https://elevenlabs.io/pricing/api: TTS $0.08 per 1K characters (v2-v4 Multilingual) or $0.04 (Turbo/Flash); STT $0.20/hour batch (Scribe v3), $0.22/hour realtime. Partially verified. Arabic quality not assessed.
- Azure retail price API https://prices.azure.com/api/retail/prices (West Europe, USD, first 100k chars read): S1 Speech to Text $1.00/hour; batch $0.18/hour; fast transcription $0.36/hour; S1 Neural TTS $15 per 1M characters; Neural HD TTS $22 per 1M. Pronunciation assessment meter was not in the part read: Unverified. Partially verified for the rest.
- OpenAI: gpt-transcribe $0.0045/min; gpt-4o-transcribe about $0.006/min; tts-1 $15 and tts-1-hd $30 per 1M characters. Partially verified.
- Gemini audio (same Google page): Gemini 3.5 Transcribe $0.003/min audio input; Gemini 3.8 Flash TTS audio output $9 per 1M tokens through 2026, $18 from 2027. Partially verified.
- Google Cloud Speech-to-Text and Text-to-Speech pages: fetched twice, no prices rendered (two attempts plus one earlier). Unverified after three attempts; the Gemini API rates above are the only Google speech figures verified.

### C. Video
- Daily https://www.daily.co/pricing/video-sdk/: $0.004/participant-minute video, 10,000 free minutes (Partially verified).
- Agora https://www.agora.io/en/pricing/: $0.59 per 1,000 minutes, 10,000 free (Partially verified).
- 8x8 JaaS (search summaries of cpaas.8x8.com/en/pricing/jitsi-as-a-service-pricing/ and developer.8x8.com/jaas/docs/faq): Developer plan free up to 25 MAU; paid tiers reported at $99/month (300 MAU), $499 (1,500 MAU), $999 (higher), overage $0.99 per MAU, recording about $0.01/min; one 8x8 page says "from $0.35/MAU": the sources conflict. Partially verified, conflicting. Direct page fetch required login: Unverified at primary level.
- Zoom Video SDK: not retrieved. Unverified.

### D. Store commissions
- Apple https://developer.apple.com/app-store/small-business-program/ : 15% under the Small Business Program (up to $1M proceeds); standard rate not stated on that page; 10% subscription-after-year-one noted in an EU context only. Partially verified.
- Google Play https://support.google.com/googleplay/android-developer/answer/112622 : subscriptions 15% (other markets); in the US, UK, EEA, Japan, Australia: 10% plus 5% billing fee for auto-renewing subscriptions; other transactions 20-25% plus 5% for first $1M, with programme variants. Partially verified (fee tables are market-specific; confirm per market).

### E. Hosting
Hetzner Cloud https://www.hetzner.com/cloud/ : "starting from" EUR 5.49/month (Regular Performance) and EUR 36.99/month (General Purpose, dedicated vCPU), excl. VAT. Specs were not on the page. This is a floor price, not a sizing. A production Laravel plus PostgreSQL plus object storage plus CDN plus managed backups cost for KSA residency is not sourced: Unverified, requires an infra quote (AWS/Azure/STC Cloud etc. not fetched).

### F. School and family benchmarks (official pages where possible)
- Kahoot: see corrected row above (Verified from official page that school plans are quote-only).
- IXL https://www.ixl.com/membership : no public prices for classroom/school (Verified); family pricing is on a separate page not fetched. Third-party sites report classroom licences from about $299-349/year: Unverified.
- Prodigy: official plans page fetch returned 404. Search summaries (Prodigy site, Mar 2026) list parent memberships per child $9.95 (Core), $14.95 (Plus), $19.95 (Ultra) monthly, with annual equivalents about $4.91/$7.41/$9.91; older Prodigy pages show different figures, so conflicting. Partially verified. School pricing: Unverified.
- Quizizz/Wayground: pricing page 404; Unverified.
- Duolingo for Schools: free for teachers per Duolingo's blog (2016, 2021); student Plus $6.99/month listed on Capterra (third party). Partially verified, dated.
- Family-plan benchmark for Quran/Arabic apps: not found. Unverified. Prodigy per-child pricing is the only family-style data point and it is per child.

### G. Revised statement on cost dominance
With verified token and minute rates, AI and video per-session costs are cents. Human scholar and teacher time is not priced anywhere in my sources, so the claim "humans dominate variable cost" remains an inference from the verified small machine costs, not a measured fact.
