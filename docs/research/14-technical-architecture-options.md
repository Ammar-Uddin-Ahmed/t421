# 14. Technical architecture options (Task C)

Date: 2026-12-09. No final stack is chosen. Items below are options and trade-offs for owner approval. Component-level vendor claims were **not researched on the web in this run**; vendor names are examples from general knowledge and are Unverified. Facts about the existing system come from docs 04 and 05 (read directly; Verified).

## 1. Existing baseline (from docs 04 and 05)
- Backend: Laravel 13 / PHP 8.3, PostgreSQL 16, Blade + Livewire customer web portal, Filament 5 admin and tutor panels, REST `/api/v1` with Sanctum bearer tokens, Reverb for chat, `PaymentGateway` driver abstraction (Alinma Pay live, sandbox), ZATCA Phase 1 invoices, `LiveSessionService` with pluggable provider (Jitsi default, Zoom/Agora pluggable).
- Mobile: Expo SDK 58, React Native, expo-router, TanStack Query, i18next with RTL, secure-store token.
- Two tracks exist today (Lisan Pro and Lisan Quran) inside one app and one backend. Doc 04 section 8 lists deferred: queues (Redis), notifications, a production video provider decision.
- Gaps relative to the new scope: no multi-tenant school/board model, no parent/child guardianship, no AI, no CMS approval workflow, no gamification, no moderation. Roles today: learner, tutor, admin only (doc 04 section 6).

## 2. Four apps: sharing options
| Option | Description | Pros | Cons |
|---|---|---|---|
| A. One backend, one identity, one design system, four front-ends (2 mobile, 2 web) | Shared API and database; per-product configuration (tenant/product flag); shared UI package | Single account across Quran and Arabic; shared school/teacher/gamification layer; one compliance surface; cheapest to run | Coupled release train; a bug or outage hits both; product-specific data rules (Quran text integrity) must be isolated; app-store review risk shared |
| B. Shared platform services plus separate product backends | Identity, billing, schools, gamification as services; Quran and Arabic domain modules separate deployments | Independent release and scaling; domain isolation for scholarly content | More infrastructure, cross-service auth and data consistency work; slower for a small team |
| C. Fully separate deployments | Two complete stacks | Maximum isolation; simplest mental model per product | Duplicated schools/boards, duplicated safety and compliance, no shared identity, double cost; contradicts the shared-layer requirement |
Likely candidate to evaluate first: A with a modular monolith (clear domain modules and per-product feature flags), with a path to B for hot components (AI, voice). This is a recommendation to evaluate, not a decision.
Mobile: one Expo codebase with two app variants (per-product bundle IDs, theme, config) vs two repos. Variants share the component library; two store listings are needed either way. Web: shared Livewire/Blade components with product themes vs a separate React/Next front-end for a public SEO site. Design system: shared tokens (doc 02 exists) plus per-product palette.
Trade-off to flag: a child-focused app and an adult app sharing one identity raises the question of age-gating and store "Kids" category rules; verify store policies (not researched).

## 3. Component build-vs-buy matrix
| Component | Build | Buy / integrate (examples, unverified) | Key trade-offs and open questions |
|---|---|---|---|
| Islamic knowledge engine | Curated, versioned corpus (Quran text with verified edition, tafsir, hadith) in PostgreSQL with provenance | Licensed datasets or open Quran APIs | Text integrity and licensing are critical; every source needs scholar-approved provenance; never let an LLM generate Quran text, always retrieve verbatim |
| AI orchestration | Thin in-app service over multiple LLM providers with routing, caching, guardrails | Orchestration frameworks and gateways | Vendor lock-in vs control; model cost spread is wide (file 15); evaluate multi-provider abstraction like the existing `PaymentGateway` pattern |
| RAG | PostgreSQL with pgvector plus keyword search, cited answers only | Managed vector DBs | Keeping vectors in PostgreSQL reduces moving parts; Arabic retrieval quality must be benchmarked; citations and refusal when no source |
| CMS with scholarly approval workflow | Filament resources with states (draft, reviewed, approved, published), two-scholar sign-off, audit trail, versioning | Headless CMS with workflows | Filament already in use, which is a build-on-existing advantage; approval gates must block AI-visible corpus changes until approved |
| LMS | Extend existing courses, cohorts, enrolments, lessons | Open-source or commercial LMS, LTI/SCORM interop | Schools may demand LTI or Google Classroom/Teams integration; decide whether interop is a launch requirement |
| Gamification engine | Own rules engine (XP, streak, goals) with safety constraints from file 12 | Third-party gamification SaaS | Child-safety and no-gambling rules favour build; third-party tools typically assume public leaderboards (Unverified) |
| Voice engine | Orchestrate STT/TTS vendors plus pronunciation/tajweed model | Cloud speech APIs; specialist recitation vendors | Tajweed assessment is not a commodity API; biometric voice data and COPPA/PDPL (file 12); latency; on-device options |
| Expert management | Profiles, credentialing, availability, sessions, payouts, reviews | Marketplace tooling | Existing tutor panel is a base; need vetting, safeguarding checks, commission logic |
| Social learning | Own groups with strict controls | Chat SDKs (moderation features) | Open chat is the Roblox failure mode (file 12); prefer closed, adult-controlled groups |
| Institutional management | Multi-tenant schools/boards/classes, roster import, parent links | SIS integration, SSO | New role model and tenancy are the largest schema change; decide tenancy strategy (row-level scoping vs schema per tenant) early |
| Analytics | Event pipeline into PostgreSQL/warehouse plus dashboards | Product analytics SaaS | Child data: avoid third-party SDK tracking in child profiles; data residency |
| Accreditation management | Records, certificates, issuer verification | Credentialing platforms | Which accreditors and boards: owner input; certificate PDFs deferred in doc 04 |
| Trust and safety | Moderation queue, reporting, audit, rate limits | Moderation APIs for text/image/voice | Needs human reviewers and escalation policy; cost line in file 15 |
| Admin | Filament panels | - | Existing; add roles (guardian, school admin, board admin, scholar reviewer, moderator) |

## 4. Cross-cutting decisions for owner approval
1. Tenancy model for schools/boards and data residency (KSA hosting vs global cloud; PDPL; not verified here).
2. Identity: one account with guardian-child delegation; child accounts without email; SSO for schools.
3. AI safety architecture: retrieval-only for religious rulings, scholar-approved corpus, refusal and escalation to a human expert; evaluation set with scholar grading.
4. Queue, cache, and observability stack (doc 04 defers Redis queues).
5. Payments beyond Alinma (store billing for in-app purchases, school invoicing, ZATCA Phase 2).
6. Video provider: Jitsi self-host vs paid SDK (prices in file 15).

## 5. Gaps
No web research was done on component vendors, so no vendor claim here is verified. Recommended next step: a time-boxed spike per component with measured cost and Arabic quality.


## ADDENDUM (vendor check, 2026-12-09)
Only these component claims were checked against official pages:
- pgvector (https://github.com/pgvector/pgvector, seen 2026-12-09): open-source Postgres extension; exact and approximate nearest-neighbour search; HNSW and IVFFlat indexes; supports Postgres 15+ (matches the project's PostgreSQL 16). License name not shown in fetch. Partially verified.
- Filament docs index (https://filamentphp.com/docs, seen 2026-12-09): lists panel configuration, multi-tenancy, security, multi-factor authentication, plugins. No built-in content approval workflow is listed, so the scholarly approval workflow would be custom or plugin work (the index page only; plugin ecosystem not checked). Partially verified.
- Speech, video, LLM provider pricing: see file 15 addendum.
Everything else in the section 3 matrix (orchestration frameworks, headless CMS, LMS/LTI, gamification SaaS, moderation APIs, chat SDKs, credentialing platforms, SIS, analytics SaaS) remains Unverified; no vendor was checked beyond the above and none is recommended. Apple and Google store policies for child-directed apps were not checked: Unverified.
