# T-421 · Lisan (لسان): Arabic learning platform

**Status:** Milestone 1 (Mon 30 Nov 2026, 4 PM). Research, brand, design system and working prototypes are built on the real MVP codebase.

## Deliverables

| # | Document | What's in it |
|---|---|---|
| 1 | [01-competitor-research.md](01-competitor-research.md) | Competitor research matrix (Preply, italki, AlifBee, Madinah Arabic, Bayyinah TV, Arabius, Kaleela, Quranic), where Lisan wins, and the Moodle / Open edX vs custom Laravel recommendation |
| 2 | [02-brand-and-design-system.md](02-brand-and-design-system.md) | Naming options (recommended: **Lisan**), track sub-brands, colour and type tokens, RTL rules, component and layout specs |
| 3 | [03-database-schema.md](03-database-schema.md) | PostgreSQL schema: 23 tables, ER diagram, integrity and concurrency rules |
| 4 | [04-backend-architecture-and-api.md](04-backend-architecture-and-api.md) | Laravel architecture, Alinma Pay flow, ZATCA invoicing, REST API for the Expo app, security |
| 5 | [05-expo-app-blueprint.md](05-expo-app-blueprint.md) | Expo app: navigation, screens, RTL configuration, payments deep link, chat |

## Prototypes: live, not mock-ups
The Milestone 1 "prototypes" are the real MVP screens running on seeded demo data, so nothing is thrown away before Thursday.

| Surface | URL (local) | Login (password `password`) |
|---|---|---|
| Customer website & portal (EN / AR, RTL) | http://127.0.0.1:8421 | `student@lisan.test` |
| Admin panel | http://127.0.0.1:8421/admin | `admin@lisan.test` |
| Tutor portal | http://127.0.0.1:8421/tutor | `tutor.omar@lisan.test` |
| Mobile app (Expo) | `cd mobile && npx expo start` | `student@lisan.test` |

## 10-minute demo script
1. **Landing page** (EN), then switch to **عربي**: the whole layout flips to RTL. Show the two separate tracks: **Lisan Pro** (indigo) and **Lisan Quran** (emerald + gold).
2. **Lisan Quran → "Quranic Vocabulary: The 80% Words"**: syllabus, outcomes, cohort picker with tutor and seats, price shown + 15% VAT.
3. **Register** (3-step onboarding: track → learner type (professional / child via institute / general) → account), then **Enroll**.
4. **Checkout**: choose mada / Visa / Mastercard / Apple Pay → the sandbox hosted payment page (standing in for Alinma Pay) → **Pay** → "You're enrolled!" → **download the ZATCA VAT invoice PDF** (bilingual, with QR code).
   - Optional: "Simulate declined card" shows the failure and retry path.
5. **My learning** dashboard: next live class (Join opens 10 min before), progress, cohort chat preview.
6. **Course view**: lessons → mark complete → progress bar; live class list; materials; "Message tutor".
7. **Chat**: cohort group chat + private thread with the tutor (tutor messages tagged).
8. **Tutor portal** (`tutor.omar@lisan.test`): today's sessions, Start / Join a live class, cohort students, reply in chat.
9. **Admin panel** (`admin@lisan.test`): revenue dashboard, courses and cohorts (generate weekly sessions), orders → **Refund** (issues a credit note), payments reconciliation, invoices.
10. **Mobile app**: same flow (catalog → checkout in the system browser → back to the app → live class → chat), in English and Arabic.

## Risks & immediate actions
| Item | Status | Action |
|---|---|---|
| Alinma Pay merchant credentials + integration guide | ⏳ pending | Request sandbox keys now. `AlinmaPayGateway` is isolated, so switching is `PAYMENT_GATEWAY=alinma` plus keys. Keep Moyasar or HyperPay as a fallback behind the same interface |
| Apple Pay | ⏳ pending | Needs an active Apple Developer account, a Merchant ID, a payment-processing certificate (issued via Alinma) and the domain verification file |
| ZATCA | ✅ Phase 1 | Phase 2 (Fatoora clearance/reporting, CSID onboarding) is not in the MVP and needs a decision |
| Store release | ⏳ | Expo builds run in Expo Go or an internal EAS build by Thursday. App Store / Play review takes extra days |

## Open questions for CTO sign-off (Asher Ali)
1. **Content ownership:** who writes the curriculum and materials? (The demo uses placeholder lessons.)
2. **Legal entity & domain:** which company appears on invoices (name, VAT, CR), and which domain (e.g. `lisan.academy`, `getlisan.com`, `lisan.sa`)?
3. **Live video engine:** Zoom API / Google Meet / Agora / Twilio / Jitsi? (The MVP uses Jitsi; the provider is pluggable.)
4. **Certificates:** are automated completion certificates required? (The table exists; the PDF generation is not built yet.)
5. **UI languages:** confirm bilingual EN + AR with toggle (built) vs Arabic-only.
6. **Thursday scope:** functional MVP (assumed) vs production launch (needs hosting, real Alinma keys and store accounts).
7. **Brand name:** approve "Lisan", or pick an alternative from the naming table.
