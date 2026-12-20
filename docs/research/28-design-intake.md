# 28 - Design intake (P0-24), 2026-12-09

Sources named by the owner: **the approved Lisan mobile Home redesign (Dec 7)** and **the Lisan Design Showcase**. Light mode only; no mockup stage; dark mode is to be removed (not part of the slice).

## 1. What I found and where

| Source | Where | Date (file) | Notes |
|---|---|---|---|
| Mobile Home redesign | `mobile/src/app/(tabs)/index.tsx`, `mobile/src/ui/Home.tsx` (+ `AmbientBackground.tsx`, `Skyline.tsx`, `glass.ts`, `ScrimScrollView.tsx`) | 2026-12-07 12:28-12:29 | Committed today in `a161018` on `design-v4-nusuk` |
| Lisan Design Showcase V4 | `docs/Lisan Design Showcase V4.html` | 2026-12-06 | 22 KB HTML, 3 sections: Home, Classes and phrase practice, Web landing and dashboard |
| Lisan Design Showcase V3 | `docs/Lisan-Design-V3-Showcase.pdf`, `docs/design/lisan-v3/Lisan_Design_Showcase_V3.html` + 15 screen files | 2026-12-06 | Includes `AppReader.dc.html` (Quran reader) |
| Lisan Design Showcase V2 | `docs/design-v2/Lisan-Design-Showcase.pdf`, `docs/lisan-design-v2/reference/*.html` | 2026-12-03 | Includes `mobile-09-quran-reader`, `mobile-08-kids`, `web-4-teacher-parent` |

**Ambiguity to confirm:** three showcases exist (V2, V3, V4). I treated **V4 (newest)** as "the Showcase" for this intake, but it does **not** match the Dec 7 Home.

## 2. Conflict between the two named sources

| Aspect | Dec 7 mobile Home (code) | Showcase V4 (HTML) |
|---|---|---|
| Header | Emerald gradient block with a star lattice and rounded bottom edge ("Nusuk-inspired") | Skyline hero, calmer day theme |
| Theme | Light tokens (paper `#F6F3EB`, teal `#0B5D4B`, gold `#C9A24B`) plus glass cards and ambient blobs | "Deep navy night theme with glass cards, and a soft sage day theme"; navy values such as `#07121f`, `#0a1a2f` |
| Type | Per theme files: Readex Pro and Amiri (v2 decision); not re-checked for V4 | "Inter replaces the rounded display face; Amiri stays for Arabic and Quran text" |
| Dark mode | Present in code (see section 4) | Shown side by side, night on the right |
| Navigation | Round service tiles, 4 per row, teal and gold tones; overlapping continue card | Four feature tiles, live-class hero |

So the Dec 7 Home (emerald, Nusuk-style) and Showcase V4 (navy night plus sage day) are **different directions**. Light-only means the V4 night theme is out regardless. **Decision needed:** is the visual direction the **Dec 7 emerald Home**, the **V4 sage day theme**, or the Dec 7 Home plus the V4 component patterns? I will not guess at build time.

## 3. Inventory of the Dec 7 Home (what is there)

- **Tokens** (`mobile/src/theme/tokens.ts`, light): ink `#12302A`, ink2 `#4F6660`, paper `#F6F3EB`, card `#FFFFFF`, teal `#0B5D4B` (primary), gold `#C9A24B` (points, mic), flame `#C2410C` (streaks only), em `#0F5A44` (Quran track only), ind `#3B4BB0` (AI and experts only), ok `#17794A`, bad `#B4361A`; hero gradient `#0B5D4B` to `#063F33`; kids ground `#FFF4DD`; Quran reader ground `#FBF4DF`; glass fills and three ambient blob colours.
- **Rule from the tokens file:** every colour has one job; no hex values outside `src/theme`.
- **Components** (`mobile/src/ui`): `HomeHeader` (gradient plus `StarPattern`), `StatChip`, `ServiceTile`, `FeatureTile`, `FeatureGrid`, `LearnCard`, `Card`, `Chip`, `Avatar`, `Meter`, `IconTile`, `SettingsRow`, `AmbientBackground`, `Skyline`, `ScrimScrollView`, 61-icon set; shared with web components under `resources/views/components/ui`.
- **Home layout:** top bar (greeting, date, streak chip, messages, avatar), continue-lesson card overlapping the header, "Learn" card with 8 service tiles, conditional live-class card (only within the hour), path and goals below. Accessibility: 44px targets, labels, reduce-transparency handling for glass.
- **Track colours:** Pro teal, Quran emerald; variant builds set the app accent (`#3A5A50` Pro, `#187A56` Quran in `app.config.js`).

## 4. Dark mode removal footprint (for when building starts)

| Surface | Where dark mode lives |
|---|---|
| Mobile | `theme/ThemeProvider.tsx` (`ThemeMode` system/light/dark, `ThemeScope`), `theme/palette.ts` (`darkColors`), `theme/index.ts`, `(tabs)/profile.tsx` (theme setting); 6 files reference `isDark`, `darkColors`, `ThemeScope` or `useColorScheme` |
| Web | `resources/css/app.css` (4 dark theme blocks), inline pre-paint script in `components/layouts/app.blade.php`, `dev/ui-kit.blade.php`, `welcome.blade.php` |
| Docs | design-v2 UI kit shows light and dark side by side |

Removal is small and low-risk, but it changes the theme API, so it is its own task after approval, not part of the slice.

## 5. Designs available for the slice screens

| Slice screen | Existing design reference | Gap |
|---|---|---|
| Quran app shell/home | Dec 7 Home pattern; Quran tokens (em, `quranGround`) | Quran-specific Home content not designed |
| Quran reader | `docs/lisan-design-v2/reference/mobile-09-quran-reader.html`; `docs/design/lisan-v3/screens/AppReader.dc.html`. V4 states word-by-word reader is not in the release | Reader is text-only in the slice; confirm which reader reference applies |
| Parent portal (web) | `docs/lisan-design-v2/reference/web-4-teacher-parent.html` | Design notes say parent tab waits for parent accounts and consent |
| Child profile and consent flow | none | Not designed. Per "no mockup stage", build directly from existing components and tokens |
| Kids experience | `docs/lisan-design-v2/reference/mobile-08-kids.html`; shell exists behind `kids_mode` | Out of the slice |

## 6. Open items
1. Which showcase and direction is canonical (section 2).
2. Whether the reader follows `mobile-09` (v2) or `AppReader` (v3).
3. Urdu needs a Nastaliq font choice before Urdu UI (decision 3).
4. Fonts: confirm Readex Pro or Inter for Latin text.

Not verified here: how each screen looks when run (I read code and the showcase text and colour values, and did not render them).

## 7. Owner decision (2026-12-09)
**Direction: the approved Dec 7 emerald Home design (Nusuk-style header with star lattice, round service tiles, overlapping continue card, glass cards), light mode only.** Showcase V4's navy night theme and sage day theme are not used, and the V4 note that its type uses Inter is not adopted; fonts stay as in the Dec 7 code (confirm in the Phase 1 design pass). Open items 1 and 4 in section 6 are therefore closed; items 2 and 3 remain.
