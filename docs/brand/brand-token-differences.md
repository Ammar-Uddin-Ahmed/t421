# Brand tokens: where the code differs from the guide

**Status (9 Dec 2026):** the owner has now supplied `docs/brand/37-brand-identity.md`. Rule zero of file 37: existing values win. The table further down still compares against `docs/02`; the file 37 comparison is in the last section.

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
| Lisan Pro accent | `pro-600` `#3346A8` | `#3A5A50` on mobile and (since 9 Dec) on web as `--pro-accent`; indigo `#3b4bb0` exists as `--ind` but is not the Pro accent |
| Lisan Quran accent | `#0F7B5F` | `#187A56` on mobile and (since 9 Dec) on web as `--quran-accent` |
| Gold | `#C8963E` | `#c9a24b` |
| Text secondary | `#5B6770` | `#4f6660` |
| Dark mode | planned phase 2 | removed (light only, by decision) |
| Fonts | Inter, IBM Plex Sans Arabic, Amiri / Amiri Quran | Inter, Readex Pro, IBM Plex Sans Arabic, Amiri (web loads Readex Pro too; no Amiri Quran) |

## Open inconsistencies inside the code

- Resolved 9 Dec 2026: the web now uses the mobile accent values (`<html data-app="pro|quran">`, `--pro-accent`, `--quran-accent`; a test keeps them equal to `mobile/app.config.js`). The dark, tint and text shades of each accent still come from the existing teal and em families, because mobile defines only one accent value per app.
- `app.json` still carries splash and adaptive-icon background hex values.
- Mobile still has `onDark`, a `tone="dark"` Chip/Meter and `StatusBar style="dark"`. These are not a dark theme (dark text on light surfaces and dark-filled components), so they were left.

## Differences from file 37 (code values kept unless noted)

| Item | File 37 | Code |
|---|---|---|
| Quran accent | existing mobile value (proposed `#0F6B4F`) | `#187A56` (existing mobile value) on both surfaces |
| Pro accent | existing mobile value | `#3A5A50` on both surfaces |
| Deep emerald | `#0A4A37` | `--em-d` `#08382b` |
| Gold | `#C9A227`, primary action in both apps, dark text on gold | `#c9a24b`. **Conflict:** today the primary buttons are teal with white text on both surfaces, and gold is used for points, rewards, the podium and the microphone (mobile `tokens.ts` header; web `bg-gold`, `text-gold-*` in 35 places). Not changed: needs an owner decision (see the report). |
| Ivory / page | `#FAF8F2` | `#f6f3eb` |
| Sage tint | `#E8F1EC` | `--teal-t` `#e3f0eb`, `--em-t` `#e1f0e8` |
| Ink | `#1B2B25` | `#12302a` |
| Success / Warning / Error | `#2E7D5B` / `#C77D12` / `#B3402F` | existing ok / warn / bad tokens kept |
| Quran font | KFGQPC Hafs; interim Amiri Quran | web loads Amiri (not Amiri Quran); mobile uses Amiri. Neither licence verified. |
| Latin UI | Inter | Inter (web also loads Readex Pro) |
| Tap targets | at least 48 px | 44 px minimum in the code |
| Dark mode | none | none (removed) |
