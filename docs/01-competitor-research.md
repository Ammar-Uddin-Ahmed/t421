# T-421 Competitor Research and LMS Build-vs-Buy

**Audience:** CTO, product stakeholders
**Date:** 29 Nov 2026
**Scope:** Preply, italki, AlifBee, Madinah Arabic, Bayyinah TV, Arabius, Kaleela, plus Quranic (app) as an extra Quran-track benchmark. Then Moodle vs Open edX vs a custom Laravel build.

> **Price caveat:** Prices come from public listings (official sites, App Store, Packagist) seen in Nov 2026. App Store prices change by region and over time. Anything marked *not verified* could not be confirmed on an official page; the source of the best available figure is given instead. All USD unless stated.

---

## 1. Executive summary

- **The market splits into three camps, and none of them covers T-421's mix.** Marketplaces (Preply, italki) sell 1:1 tutor time but no curriculum. Self-paced apps (AlifBee, Kaleela, Arabius, Quranic) have curriculum but no assigned tutor. Content libraries (Bayyinah TV) offer video lectures with no feedback loop. Nobody pairs a structured curriculum with a weekly cohort session, an assigned tutor and chat.
- **No competitor separates Professional Arabic from Quranic Arabic as two first-class tracks.** Kaleela and Arabius do dialect and daily life. Bayyinah and Quranic do Quran only. AlifBee sells "Quranic", "Medical" and "Diplomatic" as add-on courses. Business or workplace Arabic is close to absent.
- **Nobody targets Saudi payments or Saudi compliance.** Every platform we reviewed charges in USD/EUR by card or App Store. None advertises Mada, a SAR-first checkout or ZATCA e-invoices. That makes T-421 the natural choice for B2B buyers in KSA: employers onboarding expats, and Arabic institutes.
- **Price anchors:** marketplace tutors cost about $3–50 per lesson. Apps cost about $10–12 a month or $96–112 a year. Structured live programmes cost $375–700 per 90-hour course (AlifBee Academy). A cohort plus tutor plus app bundle fits between the app tier and the 1:1 tier.
- **Children in institutes are poorly served.** Only AlifBee (a separate Kids app) and Madinah Arabic (1:1 tutoring) mention children. No platform offers an institute or classroom model with teacher-managed cohorts.
- **Build vs buy: build custom on Laravel + Filament + Expo.** Moodle is the only credible "buy" option. Even so, it would need a custom Alinma Pay plugin, a custom chat and cohort UX, and a Branded Moodle App (paid yearly, with no control over the release timeline). Open edX cannot be done in 4 days.
- **MVP risk to manage:** we found no public Alinma Pay merchant API documentation (only an unofficial Laravel package with 6 installs). Get sandbox credentials now and keep a fallback ready: Moyasar or HyperPay, which both support Mada and Apple Pay.

---

## 2. Executive research matrix

| Platform | Offerings & audience | Pricing | Core features | Pedagogy | Gaps for T-421 |
|---|---|---|---|---|---|
| **Preply** | Marketplace of 1:1 Arabic tutors (MSA, dialects, some Quran). Adults, all purposes. | Tutor-set rates. Preply shows **$3–40+ per lesson**; typical **~$15–20/h** (not verified as current). Subscription billed every 28 days, tied to one tutor; reportedly at least 4 lessons per cycle (single review site, not verified). Tutor commission is 33% falling to 18%, and 100% on trial lessons. | Live 1:1 video, mobile apps, tutor messaging, scheduling. Progress quality depends on the tutor. No certificates. | Depends on the tutor. No shared curriculum or levels. | No curriculum or track structure. Quality varies widely. No cohort. USD only, no Mada or ZATCA invoice. Tutors are unhappy about the 100% trial commission. |
| **italki** | Marketplace of 1:1 tutors (MSA, Levantine, Egyptian and others). Adults. | Tutor-set rates: italki FAQ says **$5–50/h**; trials from about $5 (seen on listings). Commission is reported at **~21% for single lessons and 15–19% for packages** (third-party, not verified; older sources say 15% flat). | Live 1:1, lesson packages, apps, messaging, community. No certificates. | Depends on the tutor. | Same as Preply: no programme, no cohort, no Professional/Quran split, no local payments. |
| **AlifBee** | Self-paced MSA app (adults), separate Kids app, AlifBee Academy live courses, add-on courses (Medical, Diplomatic, Quranic), B2B/educator plans. | App Premium: 1 week, 1 year or 5 years (prices shown only in the store; App Store snapshot showed **$39.99 per quarter**, not verified as current). Academy: **$500–600 per 90-hour course** (some on sale at $375; medical staff course $700). Add-on courses **AED 150** each. | Placement test, 200+ lessons, smart review, iOS/Android/web, **one free 30-minute tutor session**, live academy classes. | CEFR-style levels starting with reading and writing. MSA as the "gateway" to dialects. | Closest overall competitor, but app, academy and Quran course are separate products. No weekly cohort with an assigned tutor and chat in one place. Quran is a bolt-on with no Nahw/Sarf depth. No Mada or ZATCA. |
| **Madinah Arabic** (madinaharabic.com) | 1:1 live Arabic (reading, writing, grammar, comprehension) and Qur'an/Tajweed. Beginner to advanced. Adults and children. Curriculum based on *Al-Kitab Al-Asasi*. | **From $15/h**, set by each teacher. Pay per lesson, no subscription. Trial at an "introductory rate" (amount not shown). Group courses priced separately, 10% off for 2 or more (prices not shown). | Zoom 1:1 with recordings in the dashboard. 30, 60 or 90-minute lessons. 50+ teachers. Free self-paced content. No app or certificates mentioned. | Classical, grammar-heavy, teacher-led. | No mobile app. Zoom sits outside the platform. No professional or business track. No cohort. Not Saudi-local. |
| **Bayyinah TV** | Video library of Quran and Arabic courses (Nouman Ali Khan), including the *Dream* Quranic Arabic programme with live sessions. Muslim general learners. | App Store: **~$10.99–11/month, $111.99/year** (US). AED 42.99 / 429.99 (UAE). €11.99 / €109.99 (IE). No official price page found. | On-demand video, mobile and TV apps, Dream live streams, promo-code free trials. | Lecture-based, Quran-centred grammar (Nahw/Sarf through tafsir). | No tutor, no feedback, no assessments or certificates found. Some users report Dream sessions missing in the app. No professional track. A cohort with a tutor beats passive video. |
| **Arabius** ("Learn Saudi Arabic") | Riyadh-based app teaching the **Saudi dialect** to expats for daily life. | **Free**, with no in-app purchases (app aggregator, not verified). Pricing for live sessions not found. | Gamified "ICE" method, spaced repetition, live sessions with native speakers (Android listing), iOS/Android/visionOS. 4.8 stars (90 ratings). | Dialect-first, immersive, games. | Dialect only: no MSA, no business register, no Quran. Small user base. Shows there is demand from KSA expats, which T-421's Professional track can capture with structured MSA and workplace Arabic. |
| **Kaleela** | Self-paced app: MSA plus Jordanian/Palestinian, Syrian, Egyptian, Iraqi and Saudi dialects. Adults, with UI in 10+ languages. | US App Store: **$11.99/month, $29.99 per 3 months, $95.99/year** (plus an unexplained $9.99 3-month item). A European review cites €9.99 / €24.99 / €69.99 (not verified). | CEFR 6 levels, video, voice recognition, streaks and badges. No live tutor or certificate mentioned. | Communicative, CEFR-aligned, dialect-friendly. | No human tutor, no cohort. No Quran or business track. Shows how far a polished app gets without humans; T-421's tutor layer is what sets it apart. |
| **Quranic** (getquranic.com, extra) | Gamified Quranic-vocabulary app. Families, schools, mosques. | App Store: **Basic $4.99, Pro $9.99, Pro Annual $49.90, Family Annual $99.99** (AppPricingLab, Jul 2026). Custom packages for schools and masjids. | Bite-size lessons, family plans, institutional packages. | Vocabulary-first ("understand the Quran"). | Light on Nahw/Sarf. No tutor or cohort. It does show that institutional (masjid or school) licensing sells, which supports T-421's institute channel. |

---

## 3. Per-platform notes

- **Preply:** largest marketplace; raised a $150M Series D at a $1.2B valuation in Jan 2026 (Sacra). Its strength is supply. Its weakness is the lack of any programme: learners must judge tutors themselves. Tutors resent the 100% trial commission, which is a recruiting angle for T-421: a salaried or fixed-fee tutor model.
- **italki:** same model as Preply. Commission reportedly went up in 2026 (~21% for single lessons). Good at dialect variety; no structured track.
- **AlifBee:** the strongest "complete" offer: app, kids, academy and B2B. It spreads across product lines and storefronts (App Store, Shopify store in AED, a separate academy site). T-421 can win by being one coherent journey with one login and one tutor.
- **Madinah Arabic:** a classic tutoring shop with a solid curriculum and low prices ($15/h). Delivery depends on Zoom, and there is no app.
- **Bayyinah TV:** top-of-mind brand for "Quranic Arabic" with the English-speaking Muslim audience. Content is strong, but learners are passive. T-421's Quran track should match its depth (Nahw/Sarf) and add what it lacks: accountability through a cohort and a tutor.
- **Arabius / Kaleela:** app-first, dialect-heavy. They confirm expat demand in KSA but leave out formal and professional MSA and give no human support.

---

## 4. Where T-421 wins

| T-421 differentiator | Gap it exploits | Who it targets |
|---|---|---|
| **Strict Professional vs Quranic tracks** (separate curricula, separate catalogues, no cross-mixing) | No competitor offers both as first-class tracks. Business Arabic is almost absent. Quran content is either a bolt-on (AlifBee) or Quran-only (Bayyinah, Quranic). | Professionals who don't want religious content; Muslims who want Quran comprehension, not "airport Arabic". |
| **Weekly live cohort + assigned tutor** | Marketplaces have tutors with no programme. Apps and Bayyinah have a programme with no tutor. | Learners who drop out of self-paced apps; buyers who find 1:1 at $15–40/h too expensive. |
| **In-platform tutor chat** | Madinah Arabic uses external Zoom. Apps have no human contact. Marketplace chat is not tied to a curriculum. | All segments. Also the main retention lever. |
| **Mada + Apple Pay (Alinma Pay), SAR pricing** | Every competitor charges in USD/EUR by card or App Store. | KSA residents, expats in Saudi Arabia, Saudi employers. |
| **ZATCA-compliant VAT invoices** | Not offered by anyone we reviewed. Needed for corporate expense claims in KSA. | B2B: HR and L&D buying for expat staff; institutes. |
| **Institute/children model** (cohorts managed by teachers) | AlifBee Kids is self-paced. Madinah is 1:1 only. Quranic sells to masjids but has no tutors. | Arabic institutes and their child cohorts. |
| **Bilingual RTL/LTR web + app with one account** | AlifBee spreads across several storefronts. Madinah has no app. | All segments. |

**Pricing hypothesis (to validate):** a SAR monthly bundle priced between apps (~$10–12/month) and 1:1 tutoring (~$60–80/month for 4 lessons), with B2B seat pricing for employers and institutes.

---

## 5. LMS build vs buy (4-day MVP)

| Criterion | Moodle | Open edX | Custom Laravel + Filament + Expo |
|---|---|---|---|
| **RTL / Arabic** | Mature. Arabic language pack and RTL themes built in. | Supported. Some MFEs (micro-frontends) and themes still need RTL fixes. | Full control. Tailwind `dir`/logical properties and Laravel localisation. Expo `I18nManager`. Must be built, but scope is small. |
| **Alinma Pay / Mada** | Payments subsystem (3.11+) has PayPal and community gateways. **No Alinma, Mada, Moyasar or HyperPay Moodle plugin found.** Needs a custom `paygw_*` plugin in Moodle PHP. | Payments run through a separate e-commerce service or custom work. **No Saudi gateway support.** Hardest option. | Direct integration. An unofficial `alinmapay/alinmapay` Laravel package exists (6 installs). Fallback: Moyasar or HyperPay (Mada, Apple Pay, STC Pay). Webhooks are standard Laravel. |
| **ZATCA invoices** | Not built in. Custom plugin. | Not built in. Custom. | Custom, but straightforward (Laravel packages for ZATCA QR/Phase 2 exist; still being evaluated). |
| **Branded mobile app** | Moodle App plans: Premium **~€499/year**. **Branded Moodle App ~ $4,000/year** (third-party figure, not verified with Moodle). Branding and features are limited; publishing is on Moodle's timeline. | Native Kotlin/Swift apps (`openedx-app-android/ios`). You build, sign and publish them yourself. The "Universal app" is on hold. Not doable in 4 days. | Expo app on the same API. Full branding. EAS builds. Store review is the critical path (submit by day 3). |
| **Live cohort session + tutor chat** | Plugins exist (BigBlueButton, chat/forum), but the UX is dated. "Assigned tutor" means configuring groups and roles. | No native live session or 1:1 chat. Needs XBlocks or external tools. | Build a cohort, tutor and chat model (Laravel Reverb or Pusher for realtime). Embed Zoom/Jitsi/Daily links for live sessions. Exactly the domain we need, nothing extra. |
| **Track separation (Professional vs Quranic)** | Categories plus cohorts work, but bleed-through across navigation, search and the app is hard to stop. | Orgs/programmes work. Heavy. | Modelled as a first-class `track` with scoped queries and policies. |
| **Hosting complexity** | PHP + DB + cron. Moderate. Upgrades and plugins are ongoing work. | Docker/Tutor, many services, large RAM needs, Python/Django skills. High. | Same stack the team already runs (Laravel + PostgreSQL). Low. |
| **Customisation effort / team fit** | Moodle plugin APIs are a learning curve for a Laravel team. Theming is fiddly. | Steepest. Different language and ecosystem. | Highest fit: Filament gives admin CRUD (courses, cohorts, tutors, invoices) in hours. |
| **4-day feasibility** | Possible only for a basic LMS. Payments, ZATCA, chat and the branded app would **not** be ready. | **Not feasible.** | **Feasible for a tight MVP** (catalogue, enrolment, payment, cohort, chat, invoice, Expo shell). Content authoring stays basic. |

### Recommendation

**Build custom: Laravel + PostgreSQL + Filament admin + Expo app.** The evidence supports the expected answer. Every T-421 differentiator (Alinma/Mada, ZATCA, cohort + assigned tutor + chat, strict track separation, branded bilingual app) needs custom work on Moodle or Open edX anyway. The extra Moodle offers (SCORM, quiz engine, gradebook) is not on the 4-day path. Moodle would be the right call only if the priority changed to rich assessment and authoring at scale with no mobile or payment deadline. Even then it should be revisited after the MVP, not adopted now.

**4-day guardrails:**
1. Request Alinma Pay sandbox credentials today and put the gateway behind an interface with a Moyasar/HyperPay adapter as the fallback.
2. Embed Zoom/Jitsi for live sessions; don't build video.
3. Use Laravel Reverb or polling for chat.
4. Submit the Expo builds by day 3 to allow time for store review.
5. Treat the ZATCA invoice as a Phase-1 simplified tax invoice (PDF with QR) and leave the Phase-2 Fatoora API integration as fast-follow unless it is legally required on day 1.

---

## 6. Sources

- Preply Arabic tutors: https://preply.com/en/online/arabic-tutors , https://preply.com/en/online/arabic-native-speakers
- Preply commission model: https://help.preply.com/zh-CN/articles/4171383-preply-commission-model ; Series D: https://sacra.com/research/preply
- Preply subscription terms (third-party): https://iconpolls.com/blogs/preply-review-2026-net-worth-and-salary-sign-up-download-profile-login-subscription-plans-user-experience-faqs
- italki Arabic teachers: https://www.italki.com/en/teachers/arabic ; commission: https://support.italki.com/hc/en-us/articles/206352068 , https://pensight.com/post/italki-commission-teachers , https://www.italki.com/en/instructorterms
- AlifBee pricing/features: https://alifbee.com/en/price-page ; App Store: https://apps.apple.com/us/app/-/id1445883041 ; Kids: https://apps.apple.com/us/app/-/id1515462185 ; Academy: https://academy.alifbee.com/?p=1225 ; Store: https://store.alifbee.com/collections/alifbee-courses
- Madinah Arabic: https://madinaharabic.com/ , https://madinaharabic.com/arabic-lessons.html , https://madinaharabic.com/pricing
- Bayyinah TV App Store: https://apps.apple.com/app/id1530635769 , https://apps.apple.com/ae/app/bayyinah-btv/id1530635769 , https://apps.apple.com/ie/app/bayyinah-btv/id1530635769 ; https://adapty.io/paywall-library/bayyinah-btv/ ; https://subger.com/en/service/bayyinah-tv
- Arabius: https://apps.apple.com/us/app/-/id1623536995 , https://appgoblin.info/apps/com.arabius.ksa.game
- Kaleela: https://apps.apple.com/us/app/id1479694656 , https://macmyths.com/apps/kaleela/ , https://www.jordannews.jo/Section-129/Technology/The-Jordanian-app-that-wants-to-teach-you-Arabic-5025
- Quranic: https://getquranic.com/pricing/ , https://apppricinglab.com/iap/apple/1381145375
- Moodle app plans: https://docs.moodle.org/en/Moodle_app_plans ; pricing (third-party): https://elearnmagazine.com/?p=56790 ; MoodleCloud: https://www.moodlecloud.com/pricing/
- Open edX mobile: https://docs.openedx.org/en/ulmo/site_ops/install_configure_run_guide/mobile.html , https://www.github.com/openedx/openedx-app-android , https://openedx.atlassian.net/wiki/spaces/OEPM/pages/6078758913/Universal+Open+edX+Mobile+Application , https://discuss.openedx.org/t/universal-open-edx-mobile-app/18785
- Payments: https://packagist.org/packages/alinmapay/alinmapay , https://moyasar.com , https://wordpress.org/plugins/moyasar/ , https://wordpress.org/plugins/hyperpay-gateways/ , https://www.checkout.com/docs/payments/add-payment-methods/mada/web
