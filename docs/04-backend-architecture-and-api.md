# T-421 (Lisan) — Laravel Backend & API Architecture

## 1. Stack
| Concern | Choice |
|---|---|
| Framework | Laravel 13 (PHP 8.3) |
| Database | PostgreSQL 16 |
| Customer portal | Blade + Livewire 4 + Alpine + Tailwind CSS 4, using logical (RTL-safe) utilities |
| Admin & tutor portals | Filament 5: two panels, `/admin` and `/tutor` |
| Mobile API | REST `/api/v1`, Laravel Sanctum bearer tokens, Eloquent API Resources |
| Real-time chat | Laravel Reverb (Pusher protocol) + Echo; Livewire polling fallback |
| Payments | `PaymentGateway` driver interface → `AlinmaPayGateway` (live) / `SandboxGateway` (local demo) |
| Invoices | ZATCA Phase 1 simplified tax invoices + credit notes, PDF via mPDF (Arabic shaping), QR via chillerlan/php-qrcode |
| Live video | `LiveSessionService` with a provider column; Jitsi Meet by default (no keys needed), Zoom/Agora pluggable |

## 2. Folder structure
```
backend/
├── app/
│   ├── Enums/                    UserRole, OrderStatus, PaymentStatus, PaymentMethod, CohortStatus, …
│   ├── Events/MessageSent.php    broadcast on private-conversations.{id} as "message.sent"
│   ├── Filament/                 Admin + Tutor panel resources, pages, widgets
│   ├── Http/
│   │   ├── Controllers/Api/V1/   Auth, Catalog, Checkout, Learning, LiveSession, Chat, Invoice
│   │   ├── Controllers/Web/      Catalog, Auth, Checkout, SandboxPayment, PaymentWebhook, Dashboard, Learn, Account
│   │   ├── Middleware/           SetLocale (en/ar + RTL), EnsureRole
│   │   └── Resources/            JSON contracts for the Expo app
│   ├── Livewire/ChatRoom.php     learner chat UI
│   ├── Models/                   23 Eloquent models (+ Concerns/HasLocalizedAttributes)
│   └── Services/
│       ├── Payments/
│       │   ├── Contracts/PaymentGateway.php
│       │   ├── Gateways/AlinmaPayGateway.php
│       │   ├── Gateways/SandboxGateway.php
│       │   ├── Data/ (CheckoutSession, GatewayNotification, RefundResult)
│       │   ├── PaymentGatewayManager.php
│       │   └── PaymentService.php        order → checkout → webhook → paid → enroll → invoice
│       ├── EnrollmentService.php
│       ├── InvoiceService.php            numbering, ZATCA QR, PDF, credit notes
│       ├── RefundService.php
│       ├── LiveSessionService.php
│       └── ChatService.php
├── config/lisan.php              brand, VAT, seller (ZATCA), gateway + Alinma keys, live provider
├── database/migrations/          catalog · cohort/learning · commerce
├── database/seeders/DemoSeeder   full demo dataset (via the real payment pipeline)
├── resources/views/              customer portal (Blade), invoice PDF, sandbox pay page
└── routes/  web.php · api.php · channels.php
```

## 3. Alinma Pay integration flow

```mermaid
sequenceDiagram
    participant L as Learner (web / app)
    participant A as Lisan API
    participant G as Alinma Pay
    L->>A: POST /orders {cohort_id}
    A-->>L: order (subtotal, VAT 15%, total)
    L->>A: POST /orders/{no}/checkout {method}
    A->>G: create hosted checkout (amount, return_url, notification_url)
    G-->>A: checkout_url + reference
    A-->>L: payment {id, checkout_url}
    L->>G: pays on the hosted page (mada / Visa / MC / Apple Pay)
    G->>A: POST /webhooks/payments/alinma (HMAC signed)
    A->>A: verify signature → store event (idempotent) → lock payment → amount check
    A->>A: captured ⇒ order paid ⇒ enrollment active ⇒ join cohort chat ⇒ ZATCA invoice
    G-->>L: redirect to /checkout/{no}/return
    L->>A: return page / GET /payments/{id}
    A->>G: fetch status (never trust the redirect)
    A-->>L: success → "Start learning" (mobile: deep link lisan://payment-result)
```

**Key design points**
- **Gateway-agnostic core.** Only `AlinmaPayGateway` knows Alinma's endpoints and field names. Alinma doesn't publish public merchant docs, so this class is written to the standard hosted-checkout pattern and will be aligned to the official spec once sandbox credentials arrive. Switching is `PAYMENT_GATEWAY=alinma` plus the `ALINMA_PAY_*` keys in `.env`.
- **Sandbox gateway** renders a simulated hosted page, then emits **HMAC-signed notifications through the same webhook handler**, so the demo exercises the real production code path. It supports approve, decline and cancel.
- **Double confirmation**: the webhook is authoritative, and the return URL re-queries the gateway. Either one completes the order, and both together are idempotent.
- **Apple Pay**: offered on Alinma's hosted page. It needs an Apple Merchant ID, a payment processing certificate (via Alinma) and the domain-verification file at `/.well-known/apple-developer-merchantid-domain-association`. On mobile, the checkout opens in the system browser (`openAuthSessionAsync`), where Apple Pay is supported.
- **Refunds** (admin): `RefundService` → gateway refund API → refund record → order `partially_refunded`/`refunded` → enrollment revoked on full refund → **credit note** (`CN-…`) with its own ZATCA QR.
- **Reconciliation**: `payments.reconciled_at` is set from the admin Payments screen (manual for the MVP; an automated settlement-file import comes later).

## 4. ZATCA invoicing (Phase 1)
- A simplified tax invoice is issued automatically on payment: sequential number, seller name and VAT number, timestamp, VAT 15% breakdown, bilingual lines.
- QR = Base64 of TLV fields: 1 seller name, 2 VAT number, 3 timestamp (ISO 8601), 4 total incl. VAT, 5 VAT amount.
- The PDF is rendered on demand by mPDF (proper Arabic shaping) and cached in `storage/app/private/invoices`.
- **Phase 2** (Fatoora clearance/reporting, CSID onboarding, cryptographic stamp, UBL XML) is **not** in the MVP. It is flagged for the CTO.

## 5. REST API (`/api/v1`) for the Expo app
Auth: `Authorization: Bearer {token}`. Localisation: `Accept-Language: en|ar`. Errors: Laravel JSON (`422 {message, errors}`, `401`, `403`, `404`, `409`).

| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| POST | `/auth/register` | – | Create a learner account → `{token, user}` (name, email, password, password_confirmation, locale, learner_type, preferred_track_id) |
| POST | `/auth/login` | – | → `{token, user}` |
| POST | `/auth/logout` | ✓ | Revoke the current token |
| GET / PATCH | `/me` | ✓ | Profile, language, learner type, preferred track |
| GET | `/tracks` | – | Both tracks with course counts |
| GET | `/courses?track=pro\|quran&level=&audience=&q=` | – | Catalog |
| GET | `/courses/{slug}` | – | Detail: outcomes, syllabus (modules → lessons), open cohorts with tutor and seats |
| POST | `/orders` | ✓ | `{cohort_id}` → pending order (reused if one already exists) |
| GET | `/orders`, `/orders/{number}` | ✓ | Order history |
| POST | `/orders/{number}/checkout` | ✓ | `{method, return_url}` → payment with `checkout_url` |
| GET | `/payments/{id}` | ✓ | Status, synced with the gateway (poll after return) |
| GET | `/enrollments` | ✓ | My courses + progress + next session |
| GET | `/enrollments/{id}` | ✓ | Full content: modules/lessons (`completed`), materials, sessions, `conversation_id` |
| POST | `/enrollments/{id}/lessons/{lesson}/complete` | ✓ | → `{progress_percent}` |
| GET | `/live-sessions?scope=upcoming\|past` | ✓ | My weekly classes (learner or tutor) |
| POST | `/live-sessions/{id}/join` | ✓ | → `{join_url}`; `409` if not yet open (opens 10 min before) |
| GET | `/conversations` | ✓ | Cohort + direct chats with unread counts |
| POST | `/conversations/direct` | ✓ | `{cohort_id}` → private thread with the cohort tutor |
| GET | `/conversations/{id}/messages?before_id=&after_id=` | ✓ | Cursor-paginated (50) |
| POST | `/conversations/{id}/messages` | ✓ | `{body}` → message (also broadcast) |
| POST | `/conversations/{id}/read` | ✓ | Mark as read |
| GET | `/invoices`, `/invoices/{number}/pdf` | ✓ | VAT invoices and credit notes |
| POST | `/api/broadcasting/auth` | ✓ | Reverb private-channel auth for `private-conversations.{id}` |

Web-only endpoints: `POST /webhooks/payments/{alinma|sandbox}` (CSRF-exempt, signature verified) and `GET /checkout/{number}/return?app_return=lisan://…` (redirects to the app deep link with `order`, `payment` and `status`).

## 6. Security
- Role checks: `User::canAccessPanel`. Only admins can sign in to `/admin`, only tutors to `/tutor`, and only students to the student portal (`/login`) and the mobile API (`/api/v1/auth/login`); students and deactivated accounts are rejected on both login forms with the standard "credentials do not match" error. After login, a saved "intended" URL is only followed if it belongs to the same panel (`App\Http\Responses\PanelLoginResponse`). ownership checks on every learner resource (orders, enrollments, invoices, conversations); private broadcast channels authorise participants only.
- Webhooks: HMAC-SHA256 signature verification, idempotency table, amount verification, no trust in redirect parameters.
- Sandbox payment pages are reachable only via **signed, expiring URLs** and only for `gateway = sandbox` payments.
- Rate limits on login/register (10/min) and chat sends (60/min). Passwords hashed with bcrypt. Sanctum tokens are per device.
- `app_return` redirects are allow-listed (`lisan://`, `exp://`, localhost) to prevent open redirects.

## 7. Running locally
```bash
cd backend
cp .env.example .env   # DB_CONNECTION=pgsql, DB_DATABASE=t421, PAYMENT_GATEWAY=sandbox
composer install && npm install && npm run build
php artisan key:generate
php artisan migrate:fresh --seed     # demo data; all passwords = "password"
php artisan serve                    # http://127.0.0.1:8000
php artisan reverb:start             # optional: real-time chat (polling works without it)
```
Demo logins: `student@lisan.test`, `admin@lisan.test` (→ /admin), `tutor.omar@lisan.test` (→ /tutor).
Webhook testing from Alinma's sandbox: `ngrok http 8000`, then register `https://<id>.ngrok.app/webhooks/payments/alinma` as the notification URL.

## 8. Deferred beyond the MVP
ZATCA Phase 2 · automated Alinma settlement reconciliation · email/SMS/push notifications · certificate PDFs · a production video provider decision · queue workers (Redis) for PDFs and notifications · multi-currency.
