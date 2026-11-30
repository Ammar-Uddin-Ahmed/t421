# T-421 — Brand & UI/UX Design Direction

> Status: proposal for Milestone 1 (Mon 30 Nov 2026). Brand is a **new, independent entity** (not Fandaqah / Dyafa).
> Name and domain availability must be cleared by legal/CTO before launch.

---

## 1. Naming options

| # | Name | Arabic | Meaning & story | Pros | Watch-outs |
|---|------|--------|-----------------|------|------------|
| **1 (recommended)** | **Lisan** | لِسان | "Tongue / language". The Quran describes itself as revealed in *lisānun ʿarabiyyun mubīn* — "a clear Arabic tongue" (16:103). One word that bridges both tracks. | Short, easy for non-Arabs to say, meaningful in both business and Quranic contexts, works as an app icon letter (ل / L) | `lisan.com` is likely taken; use `lisan.academy`, `getlisan.com`, `lisan.sa` |
| 2 | **Daad** | ضاد | Arabic is "the language of Ḍād" — the letter unique to Arabic. | Distinctive, culturally rich | Hard for beginners to pronounce |
| 3 | **Bayan** | بَيان | "Clarity / eloquent expression". | Elegant | Too close to the competitor *Bayyinah* |
| 4 | **Qalam** | قَلَم | "The pen". | Familiar | Very common name; weak trademark position |
| 5 | **Fasih** | فَصيح | "Eloquent, fluent". | Aspirational | Less memorable in Latin script |

**Recommendation: _Lisan_** — tagline **"Speak it. Understand it."** / **«تكلّمها… وافهمها»**.

### Track sub-brands (strict separation)
| Track | Name | Arabic | Promise | Colour family |
|-------|------|--------|---------|---------------|
| A | **Lisan Pro** | لسان المهني | Arabic for the workplace: meetings, email, presentations | **Indigo** |
| B | **Lisan Quran** | لسان القرآن | Understand the Quran you recite: vocabulary, Nahw & Sarf | **Emerald + Gold** |

Each track has its own colour, icon, landing page, catalog, enrollment flow and navigation. A learner always knows which world they are in.

---

## 2. Visual identity

### 2.1 Logo concept
- **Wordmark:** "Lisan" in a geometric sans with the Arabic «لسان» set beside it at the same optical height (bilingual lock-up; Arabic leads in RTL).
- **Mark:** a rounded square containing a stylised **ل** (lām), which also reads as a speech-bubble tail. It doubles as the app icon and favicon.
- **Track badges:** the same mark filled indigo (Pro) or emerald with a gold stroke (Quran).

### 2.2 Colour tokens

| Token | Hex | Use |
|-------|-----|-----|
| `brand-900` (Ink) | `#0B2733` | Headlines, dark surfaces, admin sidebar |
| `brand-700` (Lisan Teal) | `#0E5E6F` | Primary buttons, links, focus rings |
| `brand-500` | `#1A8A9E` | Hover, highlights |
| `brand-100` | `#DCEFF2` | Tinted backgrounds, selected rows |
| `sand-50` (Paper) | `#FAF7F2` | Page background (warm, calm reading surface) |
| `sand-200` | `#EDE6DA` | Dividers, card borders |
| `pro-600` (Track A) | `#3346A8` | Lisan Pro accents |
| `pro-100` | `#E4E8FB` | Lisan Pro tints |
| `quran-600` (Track B) | `#0F7B5F` | Lisan Quran accents |
| `quran-100` | `#DDF3EA` | Lisan Quran tints |
| `gold-500` | `#C8963E` | Quran ornaments, certificates, premium |
| `success` | `#1E8E4E` | Paid, enrolled, live now |
| `warning` | `#C27C0E` | Pending payment, upcoming |
| `danger` | `#C2362F` | Failed payment, refunds |
| Text primary / secondary | `#14212B` / `#5B6770` | Body copy |

Contrast: all text/background pairs meet **WCAG AA** (teal `#0E5E6F` on white = 7.0:1).
Dark mode: tokens invert to Ink surfaces (`#0B2733`) with `brand-500` accents (phase 2).

### 2.3 Typography

| Role | Latin | Arabic | Notes |
|------|-------|--------|-------|
| UI & body | **Inter** | **IBM Plex Sans Arabic** | Matched x-height and weight; both on Google Fonts |
| Display / headings | Inter 700 | IBM Plex Sans Arabic 700 | Tight tracking for Latin only (never letter-space Arabic) |
| Quranic text & lesson examples | — | **Amiri Quran** / **Amiri** | Full tashkīl (diacritics) support; used only in Lisan Quran content |
| Transliteration | Inter Italic | — | e.g. *kitāb* |

**Type scale (rem):** 0.75 · 0.875 · 1 · 1.125 · 1.25 · 1.5 · 1.875 · 2.25 · 3
Arabic body copy is set **one step larger** (≈ 1.125rem) with line-height **1.8** (Latin 1.6), because Arabic glyphs need more vertical room for diacritics.

### 2.4 Spacing, radius, elevation
- **Spacing:** 4-pt grid (`4, 8, 12, 16, 24, 32, 48, 64`).
- **Radius:** `8px` inputs and buttons · `14px` cards · `24px` hero panels · `9999px` pills and badges.
- **Elevation:** `shadow-sm` for cards, `shadow-lg` only for modals and popovers. Prefer borders (`sand-200`) to heavy shadows.
- **Layout:** 12-column grid, max content width `1200px`, 16px mobile gutters, 24px desktop gutters.

### 2.5 Iconography & imagery
- **Icons:** Heroicons / Lucide (outline, 1.5px stroke). Directional icons (arrows, chevrons, "back") are **mirrored in RTL**; non-directional icons (play, search, clock) are not.
- **Imagery:** real professionals in Gulf workplaces (Pro); calm geometric patterns and manuscript textures (Quran). No stock "tourist" clichés. Children's content uses a softer illustrated style.

---

## 3. Bilingual & RTL rules (mandatory)

1. Every screen ships in **English (LTR)** and **Arabic (RTL)**. A language toggle sits in the header; the choice is stored on the user profile and in a cookie.
2. The `<html dir="rtl|ltr" lang="ar|en">` attribute drives layout. Components use **logical properties only**: `ms-*/me-*`, `ps-*/pe-*`, `start-*/end-*`, `text-start`. Never use `left/right`.
3. Numbers: Western digits (0-9) by default in both languages for prices and invoices (ZATCA-friendly). Arabic-Indic digits are optional per user preference.
4. Currency is formatted as `SAR 1,250.00` / `1,250.00 ر.س`.
5. Mixed-direction strings (an Arabic word inside English text) use `<bdi>` / `unicode-bidi: isolate`.
6. Mobile (Expo): `I18nManager.forceRTL()` on language change, followed by an app reload. Styles use `marginStart` / `paddingEnd`.

---

## 4. Core components (web & mobile share the same spec)

| Component | Spec |
|-----------|------|
| **Button** | Variants `primary` (teal fill), `secondary` (white + sand border), `ghost`, `danger`; sizes sm/md/lg; 44px min touch height; loading spinner state |
| **Track badge** | Pill, track colour tint background + track colour text + mark icon |
| **Course card** | Cover (16:9) · track badge · title (EN/AR) · level · duration · next cohort date · price · CTA |
| **Cohort chip** | Weekday + time (local TZ) + seats left |
| **Live session card** | Status dot (Upcoming / Live now pulsing green / Ended) · tutor avatar · "Join" button enabled 10 min before start |
| **Chat** | Bubbles aligned to `end` (own) / `start` (others); tutor messages have a teal "Tutor" tag; timestamps; typing indicator |
| **Form field** | Label above, 8px radius, teal focus ring, inline error in `danger`, helper text |
| **Stat tile** (admin) | Label · big number · delta vs previous period |
| **Data table** (admin) | Sticky header, zebra-free, row hover `brand-100`, status pills |
| **Invoice** | Bilingual A4 layout, seller VAT number, ZATCA QR code, line items, VAT 15% breakdown |

---

## 5. Key layouts

### Customer web
- **Landing:** hero with tagline and two big track cards (Pro | Quran) → how it works (Learn · Live weekly · Chat with tutor) → pricing → FAQ.
- **Track landing:** track-coloured header, course grid, curriculum outline, tutors.
- **Course detail:** syllabus accordion, cohort picker, price box, sticky "Enroll" CTA on mobile.
- **Checkout:** order summary + payment method choice (Mada / Visa / Mastercard / Apple Pay), redirect to Alinma Pay, then a success/failure page.
- **Learner dashboard:** next live session (prominent), progress per course, materials, chat shortcut, invoices.

### Tutor portal (Filament `/tutor`)
Dashboard (today's sessions, unread messages) · My cohorts · Sessions (schedule / start) · Chat.

### Admin panel (Filament `/admin`)
Dashboard (revenue, new enrollments, active learners, payment success rate) · Users · Tracks · Courses · Cohorts · Enrollments · Payments · Invoices · Refunds · Live sessions · Settings.

### Mobile app (Expo)
Bottom tabs: **Home · Courses · Live · Chat · Profile**. Track choice during onboarding sets the default catalog filter.

---

## 6. Voice & tone
Warm, encouraging and precise. Short sentences. Use "you". Avoid religious over-claiming in the Pro track and corporate jargon in the Quran track.
Examples: "Your next live class starts in 2 hours." · «حصتك المباشرة القادمة بعد ساعتين.»
