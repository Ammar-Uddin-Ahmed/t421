# T-421 (Lisan) — PostgreSQL Database Schema

> Source of truth: `backend/database/migrations/*`. Engine: PostgreSQL 16, UTF-8. All money is `numeric(12,2)` in **SAR**. Enum-like columns are `varchar` backed by PHP enums (`app/Enums`) so new states don't need a migration.

## 1. Entity overview

```mermaid
erDiagram
    users ||--o| student_profiles : has
    users ||--o| tutor_profiles : has
    tracks ||--o{ courses : contains
    courses ||--o{ course_modules : has
    course_modules ||--o{ lessons : has
    courses ||--o{ course_materials : has
    courses ||--o{ cohorts : "runs as"
    users ||--o{ cohorts : "teaches (tutor_id)"
    cohorts ||--o{ enrollments : seats
    users ||--o{ enrollments : learns
    enrollments ||--o{ lesson_progress : tracks
    cohorts ||--o{ live_sessions : "weekly classes"
    live_sessions ||--o{ session_attendances : logs
    cohorts ||--o| conversations : "group chat"
    conversations ||--o{ conversation_participants : members
    conversations ||--o{ messages : contains
    users ||--o{ orders : places
    orders ||--o{ payments : "paid by"
    payments ||--o{ payment_webhook_events : notified
    orders ||--o{ invoices : "invoiced (invoice + credit notes)"
    invoices ||--o{ invoice_lines : lines
    orders ||--o{ refunds : refunded
    enrollments ||--o| certificates : earns
```

## 2. Tables

### Identity & profiles
| Table | Key columns | Notes |
|---|---|---|
| `users` | `id`, `name`, `email` (unique), `password`, **`role`** (`student`/`tutor`/`admin`), `locale` (`en`/`ar`), `timezone` (default `Asia/Riyadh`), `country`, `phone`, `is_active`, `last_login_at` | One table for all roles. Role-based access to the Filament panels (`/admin`, `/tutor`) |
| `student_profiles` | `user_id` (unique), **`learner_type`** (`professional`/`child`/`general`), `preferred_track_id`, `arabic_level`, `guardian_name/phone`, `institute_name`, `company_name`, `vat_number` | Covers all three audiences (professionals, children via institutes, general learners). `vat_number` is printed on B2B invoices |
| `tutor_profiles` | `user_id` (unique), `headline_en/ar`, `bio_en/ar`, `specialties` (jsonb), `spoken_languages` (jsonb), `years_experience` | |
| `personal_access_tokens` | Sanctum | Bearer tokens for the Expo app |

### Catalog (strict track separation)
| Table | Key columns | Notes |
|---|---|---|
| `tracks` | `code` (unique: **`pro`** / **`quran`**), `slug`, `name_en/ar`, `tagline_en/ar`, `description_en/ar`, `color`, `sort`, `is_active` | Track A = Professionals, Track B = Quran. Every course belongs to exactly one track (FK `restrict`) |
| `courses` | `track_id`, `slug` (unique), `title_en/ar`, `summary_en/ar`, `description_en/ar`, `level`, `audience` (`adults`/`kids`/`all`), `duration_weeks`, **`price`** (excl. VAT), `currency`, `outcomes_en/ar` (jsonb), `is_published`, soft deletes | |
| `course_modules` | `course_id`, `title_en/ar`, `sort` | |
| `lessons` | `course_module_id`, `title_en/ar`, `content_en/ar`, `video_url`, `duration_minutes`, `is_preview`, `sort` | |
| `course_materials` | `course_id`, `lesson_id?`, `title`, `type` (`pdf`/`link`/`video`/`audio`), `url`/`file_path` | |

Bilingual pattern: `{field}_en` + `{field}_ar` columns, resolved by `HasLocalizedAttributes::tr()` with English fallback.

### Delivery: cohorts, learning, live sessions
| Table | Key columns | Notes |
|---|---|---|
| `cohorts` | `course_id`, `tutor_id`, `name`, `starts_on`, `ends_on`, **`weekly_day`** (0=Sun…6=Sat), **`weekly_time`**, `session_minutes`, `timezone`, `capacity`, `status` (`draft`/`open`/`full`/`running`/`completed`/`cancelled`) | A scheduled run of a course with one assigned tutor. Guarantees ≥ 1 live class per week |
| `enrollments` | `user_id`, `course_id`, `cohort_id`, `order_id`, `status` (`pending`/`active`/`completed`/`cancelled`/`refunded`), `progress_percent`, `enrolled_at`, `completed_at` | **unique (`user_id`, `cohort_id`)**. Created/activated only by a captured payment |
| `lesson_progress` | `enrollment_id`, `lesson_id`, `completed_at` | unique pair. Drives `progress_percent` |
| `live_sessions` | `cohort_id`, `tutor_id`, `title`, `agenda`, `starts_at` (UTC), `duration_minutes`, **`provider`** (`jitsi`/`zoom`/`agora`/`external`), `room_name`, `join_url`, `host_url`, `status` (`scheduled`/`live`/`ended`/`cancelled`), `recording_url` | Weekly sessions are generated from the cohort schedule. The provider column keeps the video engine swappable |
| `session_attendances` | `live_session_id`, `user_id`, `joined_at`, `left_at` | unique pair |

### Chat
| Table | Key columns | Notes |
|---|---|---|
| `conversations` | `type` (`cohort`/`direct`), `cohort_id?`, `title`, `last_message_at` | One group chat per cohort + private student↔tutor threads |
| `conversation_participants` | `conversation_id`, `user_id`, `role`, `last_read_at` | unique pair. `last_read_at` powers unread counts |
| `messages` | `conversation_id`, `user_id`, `body`, `attachment_path`, soft deletes | index (`conversation_id`, `id`) for cursor pagination |

### Commerce & finance
| Table | Key columns | Notes |
|---|---|---|
| `orders` | `number` (unique, `ORD-YYYYMMDD-XXXXXX`), `user_id`, `course_id`, `cohort_id`, `subtotal`, `vat_rate` (15.00), `vat_amount`, `total`, `refunded_amount`, `currency`, `status` (`pending`/`paid`/`failed`/`cancelled`/`refunded`/`partially_refunded`), `paid_at`, `meta` | Price snapshot at time of purchase |
| `payments` | `order_id`, **`gateway`** (`alinma`/`sandbox`), `gateway_reference`, **`method`** (`mada`/`visa`/`mastercard`/`applepay`), `amount`, `status` (`initiated`/`pending`/`captured`/`failed`/`cancelled`/`refunded`), `checkout_url`, `card_brand`, `card_last4`, `failure_reason`, `raw_response` (jsonb), `paid_at`, **`reconciled_at`** | unique (`gateway`, `gateway_reference`). One order can have several attempts |
| `payment_webhook_events` | `gateway`, `event_id`, `event_type`, `payment_id`, `signature_valid`, `payload` (jsonb), `processed_at`, `error` | **unique (`gateway`, `event_id`) = idempotency**. A full audit log of provider notifications |
| `invoices` | `number` (unique, gap-free `INV-YYYY-000001` / `CN-YYYY-000001`), `type` (`invoice`/`credit_note`), `order_id`, `user_id`, `related_invoice_id`, `uuid`, `issued_at`, seller snapshot (`seller_name/_ar`, `seller_vat_number`, `seller_cr_number`, `seller_address`), buyer snapshot (`buyer_name`, `buyer_email`, `buyer_vat_number`), `subtotal`, `vat_amount`, `total`, **`zatca_qr`** (Base64 TLV), `pdf_path` | Immutable once issued; corrections go through credit notes |
| `invoice_lines` | `invoice_id`, `description_en/ar`, `quantity`, `unit_price`, `vat_rate`, `vat_amount`, `line_total` | |
| `refunds` | `order_id`, `payment_id`, `amount`, `reason`, `status` (`requested`/`processing`/`completed`/`failed`), `gateway_reference`, `processed_by`, `credit_note_id`, `processed_at` | Partial and full refunds |
| `certificates` | `enrollment_id` (unique), `number`, `issued_at`, `pdf_path` | Ready if the CTO confirms certificates |

## 3. Integrity & concurrency rules
- **Enrollment only after a captured payment.** `PaymentService::apply()` locks the payment row (`SELECT … FOR UPDATE`), then marks the order paid, activates the enrollment and issues the invoice in **one transaction**.
- **Duplicate webhooks are harmless**: the unique (`gateway`, `event_id`) constraint, and payments in a final state are never re-processed.
- **Amount check**: a notification whose amount differs from the payment amount is rejected (`failure_reason = Amount mismatch`).
- **Invoice numbering** is sequential per type and year, serialised with `pg_advisory_xact_lock`.
- Catalog FKs use `restrict` so courses, cohorts and orders with history can't be hard-deleted (soft deletes instead).

## 4. Indexes (beyond PK/FK)
`users.role`, `courses.is_published`, `cohorts.status`, `enrollments.status`, `live_sessions.starts_at`, `conversations.last_message_at`, `messages(conversation_id, id)`, `orders.status`, `payments.status`, plus every unique constraint listed above.
