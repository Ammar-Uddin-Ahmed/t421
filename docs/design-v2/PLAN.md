# Lisan design v2: Phase 0 plan

Status: **waiting for approval.** No code has been changed. Written 3 Dec 2026 from the repo as it stands today (branch `phase-3-learning-engine-gamification`).

Source documents: `docs/lisan-design-v2/CLAUDE_CODE_PROMPT.md` (the brief) and `docs/lisan-design-v2/reference/*` (the design).

---

## 1. Repo map

| Area | Where | Stack |
|---|---|---|
| Web portal | `backend/` | Laravel 13, PHP 8.3, Blade + Livewire (chat) + Alpine, Tailwind v4 (`@theme` in `resources/css/app.css`), Vite 8, Filament 5 for the admin (`/admin`) and tutor (`/tutor`) panels, Sanctum, Reverb |
| Mobile app | `mobile/` | Expo SDK 58, React Native 0.88, expo-router, TanStack Query, i18next (en, ar), `@expo/vector-icons` (Ionicons), Reanimated, Inter + IBM Plex Sans Arabic via `@expo-google-fonts` |
| API | `backend/routes/api.php`, `Http/Controllers/Api/V1` | REST, Sanctum tokens, `/api/v1/...` |
| Styling | Web: Tailwind utility classes in Blade, shared `.btn/.card/.pill/.input` in `app.css`. Mobile: `src/theme` (`ThemeProvider`, colour set, `space`, `radius`) used by inline styles | |
| i18n | Web: `lang/ar.json` (English is the key). Mobile: `src/i18n/en.ts`, `ar.ts`. Arabic switches `dir="rtl"` on web and `I18nManager` on mobile (reload) | |
| Icons | Web: `components/lisan-icon.blade.php` (inline paths). Mobile: Ionicons through `components/Icon.tsx` | |
| Checks | Web: `php artisan test --compact` (74 tests passing at last run, plus 3 new Phase 3 test files), `vendor/bin/pint`. Mobile: `npx tsc --noEmit` (clean), `npx eslint src` (0 errors, 5 old warnings). **Mobile has no test runner.** | |

## 2. Starting state you need to know about

1. **The branch has 59 uncommitted files of Phase 3 work** (dialects, quizzes, points, streaks, leaderboard, a migration, Filament resources, mobile quiz and leaderboard screens). It is not part of this task and I have not touched it. Most of what the brief calls "Built" (accent, quiz result, leaderboard, points) exists **only** in that uncommitted work.
2. The last commit, `58a5ee6 design update`, is the light/dark restyle from earlier in this conversation. v2 supersedes its look (palette, fonts, logo, button style).
3. `docs/lisan-design-v2/` is untracked.

## 3. Where v2 and the codebase disagree (decisions in section 9)

| # | Brief says | Repo today |
|---|---|---|
| A | Indigo is for AI and experts only | **Lisan Pro** track is indigo everywhere (cards, buttons, gradients) |
| B | Tabs: Home, Live, Speak, Ranks, Me | Tabs: Home, Courses, Live, Chat, Profile. Courses and Chat have no home in v2 |
| C | Speaking is the main action; mic in the tab bar | Lessons are video + text. No phrase data, no recording, no scoring (scoring is Later) |
| D | No dark palette | Dark mode shipped (web toggle, app System/Light/Dark) |
| E | Quran text only from a verified source, never typed | **Quran verses are hardcoded** in `home.blade.php`, `tracks/show.blade.php` and `learn/lesson.blade.php`; no verified source in the repo |
| F | Interface languages: English, Arabic, Urdu | English and Arabic only |
| G | Landing shows Free / Plus plans, price from config | No plans. Pricing is per course, per cohort |
| H | Logo: filled eight-point star with white ل | Rounded square with a stylised ل (`logo-mark`) |
| I | Fonts: Readex Pro (UI), Amiri (Quran) | Inter + IBM Plex Sans Arabic, Amiri Quran |

## 4. Reference screen to repo map

### Mobile (`mobile/src/app/...`)

| Ref | Screen | Status | Existing file | Plan |
|---|---|---|---|---|
| 01 | Pick an accent | Built (see note) | Accent is only a chip row in `(tabs)/profile.tsx`; onboarding in `(auth)/welcome.tsx` has no accent step | New onboarding step (writes `dialect_id` through the existing `PATCH /me`), restyle the profile chips as the same rows |
| 02 | Home | Built | `(tabs)/index.tsx`, `components/ProgressCard.tsx` | Restyle. Continue card, ring, level, path timeline from modules/lessons. Voice hint behind flag |
| 03 | Speaking lesson | Built / Designed / Later | `enrollment/[id]/lesson/[lessonId].tsx` (video + text) | Restyle the existing lesson. Phrase UI needs data (gap G1). Mic and scoring behind `voice_scoring` flag |
| 04 | Quiz result | Built | `quiz/[lessonId].tsx` | Restyle |
| 05 | Leaderboard | Built / Later | `leaderboard.tsx` | Restyle. Tabs: This week and Global are real; Class is possible from enrollments; Friends, School, contests Later |
| 06 | AI tutor | Later | none | Shell behind `ai_tutor` flag, off |
| 07 | Live sessions | Designed | `(tabs)/live.tsx` (cohort sessions) | Restyle existing sessions. Expert cards and booking behind `expert_booking` flag (gap G6) |
| 08 | Kids mode | Designed | none | UI behind `kids_mode` flag; needs backend (G7) |
| 09 | Quran reader | Designed | none | **Blocked** on a verified Quran source (decision 6) |
| 10 | Profile | Built / Designed / Later | `(tabs)/profile.tsx` | Restyle. Quiet mode, grace days, teacher preference need gap G3. Offline packs Later |
| 11 | Home in Arabic | Built | same as 02 | RTL check of every screen |

**Mobile screens that exist but are not in the design** (restyled with the new tokens and components, never dropped): welcome / login / register, courses, course detail, checkout, payment result, chat list, conversation, my course (enrollment), live-class join.

### Web (`backend/resources/views/...`)

| Ref | Page | Status | Existing | Plan |
|---|---|---|---|---|
| web-1 | Landing | Built | `home.blade.php` | Restyle. Accents section from the `dialects` table. Pricing: decision 9. Marketing stats panel must not show invented numbers |
| web-2 | Learner dashboard | Built | `dashboard.blade.php`, `components/progress-card`, `leaderboard.blade.php` | Restyle with sidebar layout. Every existing nav item (My learning, Messages, Account) stays reachable. Certificates Later |
| web-3 | Speaking lesson | Built | `learn/lesson.blade.php`, `learn/quiz.blade.php` | Restyle. Phrase / accent / tip UI needs G1 |
| web-4 | Teacher and parent | Designed | Filament tutor panel exists (`/tutor`: cohorts, live sessions only) | New. Parent view needs G7 (no parent accounts) |
| web-5 | Embassy portal | Designed | none | New. Needs a tenant model (G8) |

**Web pages not in the design** (restyled, never dropped): track, course detail, login, register, checkout, payment result, account and invoices, chat, my course, 403, test payment page, mobile menu, invoice PDF, Filament panels (own theme, out of scope unless you say otherwise).

## 5. Backend gaps (nothing will be built until you approve)

| ID | Needed for | What is missing |
|---|---|---|
| G1 | 03, web-3 | Phrase content: Arabic text, transliteration, translation, per-accent variants, audio URL, **reviewer name** (lessons only have `content_en/ar` today) |
| G2 | 02, web-2 | Daily goal setting and daily progress; path "locked/now/complete" can come from existing lessons and `lesson_progress` |
| G3 | 10 | Quiet mode, streak grace days, teacher gender preference (and per-user settings storage) |
| G4 | 05, web-2 | Badges (points ledger exists; no badges). Class board can reuse cohorts; Friends / School / contests are Later |
| G5 | web-1 | Plans (Free / Plus) if you want them; otherwise nothing |
| G6 | 07 | Expert profile fields (gender, rating, price, verified flag), availability slots, bookings. Payments Later |
| G7 | 08, web-4 | Parent accounts, parent-child link, consent records, child restrictions. Today only `guardian_name/phone` text on the profile |
| G8 | web-5 | Organisations (tenants), branding, cohort membership, reports, attendance data |
| G9 | 09 | Verified Quran text, translations and tafsir with reviewer and source, tajweed annotations, reciter audio, hifz tracker |
| G10 | 03, 06 | Speech scoring and AI tutor services (Later) |
| G11 | 10 | Urdu locale value (`users.locale` is a free string today, likely no change) |

## 6. Foundations (Phase 1)

**Mobile**
- Replace the colour set in `src/theme` with the v2 tokens (one module). Keep `ThemeProvider`; old key names stay as aliases until every screen is migrated, then are deleted.
- Fonts: `@expo-google-fonts/readex-pro` (400, 500, 600, 700) and `@expo-google-fonts/amiri` (400, 700). The splash already waits for fonts; extend it. Keep Inter / IBM Plex until the end.
- Icons: add `react-native-svg` and a v2 icon set that uses the reference SVG paths (1.75 stroke). Ionicons stay until each screen moves over.
- Rings, star pattern and logo mark use `react-native-svg`.
- RTL: follow the existing `useDirection` plus `I18nManager` reload pattern; use `start`/`end` style props only.

**Web**
- Re-point the `@theme` tokens in `app.css` to the v2 values and add the new ones (flame, gold, ind, ok, bad and their tints), so existing views restyle immediately; then migrate classes screen by screen.
- Fonts via the existing Google Fonts link: Readex Pro and Amiri.
- Logo mark and star pattern as Blade components / CSS. Logical properties everywhere (`ms-`, `pe-`, `text-start`).

**i18n:** every new string goes through `__()` (web) or the i18n files (mobile), with en and ar. I will keep a list of Arabic strings that need native review in `docs/design-v2/ARABIC_REVIEW.md`.

## 7. Shared components (Phase 2)

Mobile and web both get: Button (variants and sizes, press base on learner screens only), IconButton, Chip, Meter, ProgressRing, Avatar, IconTile, Card, HeroPanel, LogoMark, SegmentedControl, Switch, RadioOption, TextField, TopBar, TabBar (mobile), SettingsRow, KpiCard, StreakWeek, PathTimeline, ChatBubble, Podium. Web only: Sidebar, TopNav, DataTable, BarChart.

UI kit: a dev-only mobile screen (hidden unless `__DEV__`) and a web page at `/dev/ui-kit` (local environment only). Both show every component in en and ar.

## 8. Phases, order and risks

Phases 1 to 8 follow the brief. Proposed refinements:

- **Phase 3 (mobile Built screens)** starts with the tab bar, because decision B affects every screen.
- **Phase 4** builds Kids, Live experts, AI tutor and Quran only as far as decisions 5, 6 and the backend gaps allow. Items with no data stay behind flags and show an honest empty state, never sample data.
- **Phase 6** splits: teacher view first (can use cohorts and quiz data), parent view and embassy only after G7 and G8 are approved.
- Each phase ends with: `tsc`, `eslint`, `php artisan test`, `pint`, and a side-by-side check against the reference HTML.
- **Biggest risks:** (1) the Quran text rule, (2) the tab bar losing Courses and Chat, (3) designed screens needing backend work that is not approved, (4) the dark palette not existing in the design, (5) new Arabic strings needing human review.

New dependencies (mobile only): `react-native-svg`, `@expo-google-fonts/readex-pro`, `@expo-google-fonts/amiri` (all exist on npm). No web dependencies.

## 9. Decisions needed

1. **Git base.** Commit the Phase 3 work first (or tell me to carry it as is), then I create `design-v2` from it. Recommended: you commit it, I branch.
2. **Lisan Pro colour.** Recommended: Pro becomes teal like the rest of the Arabic app; indigo is used only for AI and experts. Track names stay.
3. **Dark mode.** Recommended: keep it, with dark values derived from the v2 tokens and marked "proposed, not in the design". Alternatives: drop it, or freeze it until the design supplies dark values.
4. **Tab bar.** Recommended: Home, Live, Speak, Ranks, Me as designed. Courses moves into Home ("Your courses" and "Browse all") and Me. Chat becomes a message icon with unread badge in the Home top bar, plus a row in Me. Nothing is removed.
5. **What the Speak button does while scoring is off.** Recommended: it opens the current lesson in listen-and-read mode (phrase, audio, accent switch, quiz), and the mic control appears only when `voice_scoring` is on.
6. **Quran source.** Which verified source should I use (for example the Tanzil text, or an API you already license)? Until you decide, the reader (09) stays blocked, and I propose replacing the three hardcoded verses with that source or removing them.
7. **New mobile dependencies:** approve the three packages above.
8. **Urdu.** Add now with machine-drafted strings flagged for review, or defer until a translator is available?
9. **Landing pricing.** Show real course fees from the catalogue ("from SAR x") and skip Free / Plus until a plan exists, or approve G5?
10. **Backend gaps.** Which of G1 to G11 are approved for design, and in what order? Suggested first: G1 (phrase content), G3 (settings), G2 (daily goal).
11. **Filament panels.** Leave on their own theme (recommended), or restyle?

## 10. What I will not do without asking

Push, merge, deploy, run EAS builds, touch `app.json` / `eas.json` identifiers or versions, edit `.env`, add migrations or endpoints, change route auth, or write any Quran text myself.
