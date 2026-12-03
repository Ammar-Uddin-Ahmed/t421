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
- [x] Quran import plan reviewed; decisions recorded below. Importer starts when the downloaded file is in the repo

## Phase 2: Shared components
- [x] Mobile components (`mobile/src/ui`) and the dev-only UI-kit screen (`src/app/ui-kit.tsx`, link in Profile): en and ar (mirrored), light and dark side by side
- [x] Web components (`resources/views/components/ui`) and the UI-kit page (`/dev/ui-kit`, local only): en and ar (mirrored), light and dark side by side
- [x] 61-icon set shared by both platforms (45 from the design, 16 extras for existing features)
- [x] Shared Arabic glossary (`glossary.ar.json`, `ARABIC_GLOSSARY.md`) with a check script: `node docs/design-v2/check-arabic-glossary.mjs`. Locked = مقفل, Incorrect = غير صحيح everywhere; the reference was updated to match.
- [x] Streak week matches the reference "Streak" card (done = solid flame with a check, grace = outlined with a shield, today = ringed) on web and mobile
- [x] Progress ring mirrors in RTL (web and mobile); segmented control is a group of buttons with aria-pressed (tabs mode with arrow keys only for tab panels)
- [ ] Mobile TabBar is presentational; it is wired to the navigator in Phase 3

## Phase 3: Mobile, Built screens
- [x] Tab bar with centre mic (Home, Live, Speak, Ranks, Me); Courses and Chat are root routes one tap from Home
- [x] 01 Pick an accent (onboarding step) · [x] 02 Home · [~] 03 Speaking lesson (restyled lesson in listen-and-read mode; phrase UI waits for G1) · [x] 04 Quiz result · [x] 05 Leaderboard · [x] 10 Profile · [x] 11 Arabic home
- [x] Screens not in the design restyled: welcome, login, register, courses, course detail, checkout, payment result, chat, conversation, my course, live (current sessions)
- [ ] Open: full light/dark by en/ar check of every screen on a real device; quiz with live data (demo data has none)

## Phase 4: Mobile, Designed and Later screens
- [~] 07 Live sessions: current sessions restyled in Phase 3; expert UI is a flag-gated shell with an empty state (no expert data; G6)
- [~] 08 Kids mode: flag-gated shell, social features disabled with the consent notice (G7)
- [ ] 09 Quran reader: blocked on the Tanzil import and your decisions
- [x] 06 AI tutor shell (flag off, AI labelling in place)

## Phase 5: Web, Built pages
- [x] Landing (copy changes in LANDING_COPY_CHANGES.md; real course fees, no Free/Plus)
- [x] Learner dashboard (v2 sidebar layout; streak week and daily goal left out until G2/G3)
- [~] Speaking lesson (current lesson restyled; phrase UI waits for G1)
- [x] Pages not in the design: track, course, login, register, checkout, result, account, chat, my course, quiz, leaderboard, 403, test payment

## Phase 6: Web, Designed pages
- [~] Teacher view: /teach for tutors, read-only, real data only (parent tab, speaking scores, assignments, export and nudges need data that does not exist)
- [ ] Parent view: waits for G7 (parent accounts and consent)
- [ ] Embassy portal: waits for G8 (organisations)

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

## Decisions (4 Dec 2026, after Phase 2)
- Arabic wording: one shared glossary for both apps; مقفل for Locked and غير صحيح for Incorrect. `ARABIC_REVIEW.md` and the glossary still go to a native Arabic speaker before release.
- Do not leave servers or other background processes running after a check.
- G1 to G3: proposals in `BACKEND_PROPOSALS_G1_G3.md`; nothing written or run until approved. G4 to G11 wait.

## Quran decisions (4 Dec 2026)
- Tanzil Uthmani, **XML** (each verse tagged with surah and ayah). Pause marks ON, sajdah signs ON, rub-el-hizb OFF, sequential tanweens OFF. Tatweel-below-superscript-alef: import both variants locally, keep whichever renders correctly in Amiri on iOS, Android and web, with screenshots. Downloaded file committed unchanged with its SHA-256.
- Verse references are not confirmed from memory: after import, match each old hardcoded string against the imported text (diacritics removed) and report the matches (12:2 and 43:3 are near-identical, so show both) and any differences.
- `quran_ayat`: read-only, unique (surah, ayah), plus source, source version, file checksum and import date. No write endpoints. Import fails unless 114 surahs and 6,236 ayat are found and every surah's count matches the metadata. Credit line "Quran text: Tanzil Project, tanzil.net (CC BY 3.0)" with a link in the Quran reader and on the About/credits page.
- Surah names and other metadata from Tanzil's `quran-data.xml`, only fields actually in the file. Missing fields (for example Meccan/Medinan) stay out and are reported.
- Word-by-word glosses: hidden on the home and track pages; lesson glosses are authored lesson content, show the reviewer's name, and nothing goes live until a qualified teacher has reviewed it.
- Commercial use of the Tanzil text: you will confirm separately; not blocking.

## G1 phrase content and the speaking lesson (approved 4 Dec 2026)
- [x] Backend G1: tables lesson_phrases, phrase_variants, phrase_words, tutor_profiles.is_content_reviewer; review rule enforced in the database (PostgreSQL CHECK, verified by a rolled-back insert) and in the application; editing reviewed content sends it back to draft; PhraseService; read-only API (`GET /api/v1/lessons/{lesson}/phrases`, `GET /api/v1/phrases/{phrase}/variants/{dialect}`); admin phrase editor with Publish/Unpublish; demo phrases seeded as drafts only. Migration applied to the LOCAL dev database only.
- [x] Mobile speaking lesson (listen-and-read) at `/practice/[lessonId]`, entry on the lesson screen and the Speak tab; web "Practise phrases" section on the lesson page. Both appear only when published phrases exist.
- [ ] Not built: audio playback (needs `expo-audio`, approval), Hold to speak and feedback card (voice scoring), phrase completion tracking (G2), Quran phrases.
- Decisions applied: D reviewer = admins and tutors with the flag; E credential = free text; F no Quran columns; G build-time flags.

## G2, G3 and the Quran importer scaffold (4 Dec 2026)
- Decisions A to C applied: sequential unlock on (`lisan.learning.sequential_unlock`), phrase points 0 (`lisan.gamification.phrase_points`), grace days 2 per week automatic (`lisan.gamification.grace_days_per_week`).
- [x] G2: `student_profiles.daily_goal`, `phrase_progress`; `POST /api/v1/phrases/{phrase}/complete`; `daily_goal` and `week` in `GET /api/v1/me/progress`; `GET /api/v1/enrollments/{id}/path` (states: complete, now, locked, and open when unlocking is off). Locking is a read-side rule only; completing a lesson is not blocked server-side.
- [x] G3: quiet mode, grace days enabled, teacher gender preference (private) and daily goal in `PATCH /api/v1/me/settings`; grace days table and logic; web Account page fields. The week array has a fifth state `missed` for a past day with no activity and no grace.
- Migrations applied to the LOCAL dev database only (own files with --path). The Quran migration is still PENDING on purpose.
- [x] Quran importer scaffold (no real data): migration (pending), read-only models, parser, `quran:import` (--inspect, --dry-run, refuses unless 114 surahs and 6,236 ayat and counts match the metadata), `quran:match`, read-only API, `/credits` page with the Tanzil credit line and the file header notice. Verified from tanzil.net: the metadata file `quran-data.xml` structure. NOT verified: the text XML layout (Tanzil does not document it): run `--inspect` on the real file first.
- [ ] Waiting for the owner: the Tanzil text XML, `quran-data.xml` and the second tatweel variant in `backend/database/data/quran/`.
- [ ] Not yet wired into the screens: daily goal, streak week and settings on mobile Home/Me and the web dashboard; phrase completion call from the practice screen; the path from the new endpoint instead of the client-side rule.
