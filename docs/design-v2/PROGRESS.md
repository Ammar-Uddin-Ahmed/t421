# Lisan design v2: progress

Branch: `design-v2` (created from `f98cafe`, the Phase 3 commit). Plan: `docs/design-v2/PLAN.md`. Decisions: see "Decisions recorded" below.

## Phase 0: Explore and plan (no code changes)
- [x] Map the repo: web and Expo app locations, stacks, styling, i18n, navigation, icons, test and lint commands
- [x] Match each reference screen to an existing route or screen file, or mark it new
- [x] List backend gaps for Designed and Later items (no migrations)
- [x] Write `docs/design-v2/PLAN.md` and `docs/design-v2/PROGRESS.md`
- [x] Approved with decisions (below)

## Phase 1: Foundations
- [x] Tokens in both apps (one source each): `mobile/src/theme/tokens.ts`, `backend/resources/css/app.css`
- [x] Fonts loaded (Readex Pro, Amiri) on both
- [x] Logo mark and star pattern: mobile `LogoMark`, `StarPattern`; web `<x-logo-star>`, `<x-star-pattern>`
- [x] RTL plumbing and i18n key structure: mobile `src/i18n/locales.ts` registry (Urdu listed, disabled); web `lisan.rtl_locales`
- [x] Pro is teal, with a gold "Pro" chip on the track badge (web and mobile)
- [ ] Quran import plan: written, waiting for your review (`QURAN_IMPORT_PLAN.md`)

## Phase 2: Shared components
- [ ] Mobile components and the UI-kit screen
- [ ] Web components and the UI-kit page

## Phase 3: Mobile, Built screens
- [ ] Tab bar with centre mic
- [ ] 01 Pick an accent
- [ ] 02 Home
- [ ] 03 Speaking lesson
- [ ] 04 Quiz result
- [ ] 05 Leaderboard
- [ ] 10 Profile
- [ ] 11 Arabic home
- [ ] Screens not in the design: welcome, login, register, courses, course detail, checkout, payment result, chat, conversation, my course, live

## Phase 4: Mobile, Designed and Later screens
- [ ] 07 Live sessions
- [ ] 08 Kids mode
- [ ] 09 Quran reader
- [ ] 06 AI tutor shell (flag off)

## Phase 5: Web, Built pages
- [ ] Landing
- [ ] Learner dashboard
- [ ] Speaking lesson
- [ ] Pages not in the design: track, course, login, register, checkout, result, account, chat, my course, 403, test payment

## Phase 6: Web, Designed pages
- [ ] Teacher and parent view
- [ ] Embassy portal

## Phase 7: Arabic and accessibility pass
- [ ] Every screen checked in ar (mirrored) and en
- [ ] Targets, labels, contrast and focus order checked

## Phase 8: QA
- [ ] Lint, type-check and tests pass
- [ ] Both apps run; each screen compared side by side with its reference file
- [ ] Remaining gaps and follow-ups listed
- [ ] Old styles deleted, list recorded here

## Decisions recorded (3 Dec 2026)
1. Git: Phase 3 committed on its own, `design-v2` branched from it. Nothing pushed.
2. Pro is teal; indigo only for AI and experts; gold "Pro" chip.
3. Dark mode kept. Dark values are derived and marked NOT IN DESIGN; show light and dark side by side on the UI-kit screen and page (Phase 2).
4. Tab bar: Home, Live, Speak, Ranks, Me. Courses one tap from Home. Chat is a Home top-bar icon plus a row in Me.
5. Speak tab always shows the mic. Voice scoring off: opens the current lesson in listen-and-read mode; "Hold to speak" hidden until `voice_scoring` is on.
6. Quran: Tanzil Uthmani, verbatim, CC BY 3.0. Plan first, then import, then replace the three hardcoded verses. Tajweed colours off.
7. Mobile dependencies approved and installed: `react-native-svg`, `@expo-google-fonts/readex-pro`, `@expo-google-fonts/amiri`. react-native-svg is native: **a new EAS / dev-client build is needed** (Expo Go already includes it). I do not run EAS.
8. Urdu deferred. Structure ready. Needs a Nastaliq font decision later.
9. Pricing: show real course fees, skip Free/Plus, no "always free" claim unless true. List copy changes in Phase 5.
10. G1, G2, G3 approved as proposals only: show migrations and endpoints before writing; migrations local only. G4 to G11 wait.
11. Filament stays on its own theme.

## Old styles to delete at the end (Phase 8)
- Mobile: legacy colour aliases in `src/theme/index.ts` (`brand900`, `brand700`, `brand500`, `brand100`, `sand50/100/200`, `white`, `text`, `textMuted`, `textSubtle`, `success*`, `warning*`, `danger*`); legacy `typeScale`; `BrandMark.tsx`; packages `@expo-google-fonts/inter` and `@expo-google-fonts/ibm-plex-sans-arabic` (no longer loaded).
- Web: legacy colour aliases in `app.css` (`sand-*`, `brand-*`, `pro-*`, `quran-*`, `gold-100/500`, `success`, `danger`, `warning`, `muted`, `surface`, `mist`, `gold-soft`); `components/logo-mark.blade.php`; weight 800 headings (Readex Pro has 400 to 700).
- Stray hex values still in screens, to be replaced as each screen migrates: mobile `(auth)/welcome.tsx`, `(tabs)/courses.tsx`, `checkout.tsx` (payment brand colours).
