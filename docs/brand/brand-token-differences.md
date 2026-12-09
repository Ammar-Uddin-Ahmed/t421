# Brand tokens: where the code differs from the guide

**Status:** the brand guide `docs/brand/37-brand-identity.md` does not exist in the repository, so the comparison below uses the only brand document that does: `docs/02-brand-and-design-system.md`. Per the instruction, the values already in the apps win. When file 37 is supplied, redo this comparison.

## The four app accent values (before the change, 9 Dec 2026)

| App | Web (CSS) | Mobile (`app.config.js` `extra.appProfile.accent`) |
|---|---|---|
| Lisan Pro (teal) | `--teal` `#0b5d4b` | `#3A5A50` |
| Lisan Quran (emerald) | `--em` `#0f5a44` | `#187A56` |

The combined app is `#0b5d4b` on both. Owner decision (9 Dec 2026): keep the existing colours; Lisan Quran is emerald and Lisan Pro is teal; where web and mobile differ, the web follows mobile (the approved 7 Dec Home is the mobile one). Gold is the action colour only.

## Token sources (one per surface)

- Web: CSS variables in `backend/resources/css/app.css`.
- Mobile: `mobile/src/theme/tokens.ts` and `palette.ts`.
- Per-app accent: web `<html data-app="arabic|quran">` (set from `LISAN_APP`, `config/lisan.php` `apps`); mobile `app.config.js` `extra.appProfile` (`APP_VARIANT=pro|quran`). Lisan Pro uses teal, Lisan Quran uses emerald (both existing tokens).
- Light mode only on web, mobile and the Filament panels. The dark token blocks and theme toggle were removed.
- No logo or icon was created or replaced.

## Differences from docs/02 (code values kept)

| Item | docs/02 | Code (kept) |
|---|---|---|
| Ink / headings | `#0B2733` | `#12302a` |
| Primary teal | `#0E5E6F` (blue-teal) | `#0b5d4b` (green-teal) |
| Paper | `#FAF7F2` | `#f6f3eb` |
| Lisan Pro accent | `pro-600` `#3346A8` | teal `#3A5A50` in `app.config.js`; web uses the teal token; indigo `#3b4bb0` exists as `--ind` but is not the Pro accent |
| Lisan Quran accent | `#0F7B5F` | `--em` `#0f5a44` on web; `#187A56` in `app.config.js` |
| Gold | `#C8963E` | `#c9a24b` |
| Text secondary | `#5B6770` | `#4f6660` |
| Dark mode | planned phase 2 | removed (light only, by decision) |
| Fonts | Inter, IBM Plex Sans Arabic, Amiri / Amiri Quran | Inter, Readex Pro, IBM Plex Sans Arabic, Amiri (web loads Readex Pro too; no Amiri Quran) |

## Open inconsistencies inside the code

- The mobile Quran accent in `app.config.js` (`#187A56`) is not the web `--em` value (`#0f5a44`), and the Pro accent (`#3A5A50`) is not the web teal (`#0b5d4b`). These hex values live outside `src/theme` because Expo reads the config before the app starts. Owner to choose which value is canonical.
- `app.json` still carries splash and adaptive-icon background hex values.
- Mobile still has `onDark`, a `tone="dark"` Chip/Meter and `StatusBar style="dark"`. These are not a dark theme (dark text on light surfaces and dark-filled components), so they were left.
