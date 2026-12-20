# Lisan design v2: implementation brief for Claude Code

You are implementing the approved **Lisan design v2** in this codebase: the **Expo mobile app** and the **Laravel web portal**, for both the **Arabic app** (spoken Arabic in many accents) and the **Quran track** (Lisan Quran). Read this whole file before you change anything.

---

## 1. The task

Restyle every existing screen to match the v2 design, and build the new screens the design adds, on both platforms, in English and Arabic (right-to-left). Keep every feature that works today. Nothing in the current app and nothing in the design may be dropped.

## 2. Ground rules (always)

1. **Explore before you edit.** Phase 0 changes no code. It ends with a plan, and then you **stop and wait for approval**.
2. **Follow the repo's existing stack and patterns** (styling approach, navigation, i18n, icon library, state, API layer). Don't add a new UI framework or styling library unless the repo has none.
3. **Keep behaviour.** Screens marked *Built* get a visual restyle only; their logic, API calls and data flow stay the same.
4. **No invented data.** The reference screens contain sample content (Amina Khan, Layla K., Bilal H., 1,240 points, $14 / 30 min, "Embassy of [Country]", [YOUR PRICE]). Production code reads real data from the existing APIs. Sample data may appear only in fixtures, stories or the UI-kit screen.
5. **No backend changes without asking.** No new migrations, tables, endpoints or permission changes until I approve them. List what's needed in the plan.
6. **Features marked *Later*** (voice scoring, AI tutor, payments, offline packs, voice commands): build the UI shell behind a feature flag, off by default, with no fake behaviour.
7. **Git:** work on a branch named `design-v2`. Commit per phase with clear messages. **Don't push, merge, deploy, run EAS builds or submit to stores.** Don't touch `app.json`/`eas.json` identifiers, signing or version numbers, or any `.env` or secrets file.
8. **Ask when unsure.** If a design element has no matching data, or two approaches would change behaviour, ask instead of guessing.
9. Keep the old styles until every screen is migrated. Delete unused styles only at the end, and list what you deleted.

## 3. Where the design lives

`lisan-design-v2/reference/` holds static HTML copies of every v2 screen. Open `index.html` in a browser to see them all.

| File | What it is |
|---|---|
| `lisan2.css` | **Source of truth for tokens and component styles.** Read it first. |
| `00-design-system.html` | Colours, type, buttons, chips, controls, shape, icons, pattern |
| `00-overview.html` | Spec coverage table: which requirement lives on which screen, and its status |
| `web-1` … `web-5` | Web portal pages (1440px wide, fluid down to phone width) |
| `mobile-01` … `mobile-11` | Phone screens (390×844) |

Read the markup for exact values (paddings, radii, font sizes, colours, copy). Copy exact numbers; don't round them to a framework default. **Translate** the markup into the platform's components. Don't paste HTML into React Native.

## 4. Design tokens (from `lisan2.css`)

### Colour (every colour has exactly one job)

| Token | Hex | Job |
|---|---|---|
| `ink` | `#0E2A33` | Text, dark surfaces, sidebars |
| `ink2` | `#4B5B62` | Secondary text (the lightest text colour allowed on paper or white) |
| `paper` | `#F8F5EF` | Page background |
| `card` | `#FFFFFF` | Cards |
| `sunk` | `#F2EDE4` | Recessed areas, segmented control track |
| `line` / `line2` / `track` | `#E7E0D4` / `#D6CCBA` / `#ECE6DB` | Borders, strong borders, progress track |
| `teal` / `teal-d` / `teal-t` / `teal-t2` / `teal-x` | `#0E5E6F` / `#0A4552` / `#E4F0F1` / `#C6E0E4` / `#0B4E5C` | Primary actions, selected state, hero panels |
| `gold` / `gold-d` / `gold-t` / `gold-x` | `#C8963E` / `#9A6F24` / `#F7EEDB` / `#77510F` | Points, rewards, the microphone |
| `flame` / `flame-t` / `flame-x` | `#C2410C` / `#FCEBE1` / `#9A3412` | **Streaks only** |
| `em` / `em-d` / `em-t` / `em-x` | `#0F7B5F` / `#0B5E48` / `#E2F2EA` / `#0A5743` | **Quran track only** |
| `ind` / `ind-t` / `ind-x` | `#3B4BB0` / `#E9ECFA` / `#2F3C93` | **AI and experts only** |
| `ok` / `ok-t` | `#17794A` / `#E3F3E9` | Correct, on track |
| `bad` / `bad-t` | `#B4361A` / `#FBE8E1` | Incorrect, needs attention |

- The `-t` colours are tints (backgrounds). The `-x` colours are text on those tints. Every pair passes WCAG AA, so don't lighten text colours.
- The embassy portal uses `#17304A` as the embassy's own brand colour (sidebar, Invite button). It is a per-tenant brand value, not a global token.
- Kids mode uses a warm `#FFF4DD` ground with `#EFD9A8` chunky shadows. The Quran reader uses a `#FBF8EF` ground.

### Type

- **Readex Pro** (400, 500, 600, 700) for all interface text, Latin and Arabic.
- **Amiri** (400, 700) for Quran text and fully vowelled example sentences only.

| Style | Size / line height | Weight | Notes |
|---|---|---|---|
| display | 60 / 1.05 (hero 64, sections 42–44) | 600 | letter-spacing −0.03em |
| h1 | 30 / 1.15 | 600 | −0.02em |
| h2 | 22 / 1.25 | 600 | |
| h3 | 17 / 1.3 | 600 | |
| lead | 19 / 1.55 | 400 | `ink2` |
| body | 15 / 1.6 web, 16 mobile | 400 | |
| sm | 13.5 / 1.45 | 400 | |
| cap | 12, uppercase, +0.06em | 600 | `ink2` |
| kpi | 32 / 1.1, tabular numbers | 600 | |

The smallest text anywhere is 11px (tab bar labels).

### Shape, spacing, depth

- Radius: 12 small controls, 14 buttons (16 large), 20 cards, 24–28 hero panels, 26–32 kids tiles, 999 chips.
- Spacing steps used: 4, 6, 8, 10, 12, 14, 16, 20, 24, 28, 32, 40, 48, 56, 64, 88.
- Web content: max width 1200px with 32px side padding.
- Mobile: 20px side padding. The design assumed content starts 60px from the top and keeps 34px for the home indicator. Use real safe-area insets, not those fixed numbers. Tab bar height is 88px.
- Depth comes from borders, not blur shadows. **Learner surfaces only** add a 3px solid "press" base under primary buttons (`teal-d`, `gold-d`, `em-d`). Teacher and embassy portals use flat buttons.

### Brand mark and pattern

- **Logo mark:** a filled eight-point star with a white `ل` in the centre. SVG in a 40×40 viewBox: `M8 8h24v24H8z` plus `M20 3l17 17-17 17L3 20z`, both filled.
- **Star pattern:** the same star outlined, tiled every 56px (48px on mobile), white 1px stroke at 10–13% opacity. Used on teal, emerald and ink hero panels only.

### Icons

24px grid, 1.75 stroke, round caps and joins. Paths are in the reference markup. If the repo already uses an icon library (for example Lucide), use its equivalents at a 1.75 stroke. Directional icons (back, chevrons) flip in RTL. Play, mic and search do not.

## 5. Shared components (build once per platform, then reuse)

`Button` (primary, gold, quiet, clear-on-dark, link, em, ind, ink; sm 44 / md 48 / lg 56; optional press base) · `IconButton` (44×44 minimum, round option) · `Chip` (30px as a label, 44px when tappable; tint variants) · `Meter` (8px progress bar) · `ProgressRing` · `Avatar` (initials; 32/40/56; gold "me" variant) · `IconTile` · `Card` / `SoftCard` · `HeroPanel` (with star pattern) · `LogoMark` · `SegmentedControl` · `Switch` · `RadioOption` · `TextField` · `TopBar` · `TabBar` · `SettingsRow` · `KpiCard` · `StreakWeek` · `PathTimeline` · `ChatBubble` (each AI bubble carries a small "AI" avatar) · `Podium` · web-only `Sidebar`, `TopNav`, `DataTable` (scrolls sideways on narrow screens), `BarChart` (value labels on every bar).

**Mobile tab bar:** five tabs in this order: Home, Live, **Speak** (centre, a raised 60px gold mic circle that opens the speaking flow), Ranks, Me. In Arabic the order mirrors.

Add a dev-only UI-kit screen (mobile) and page (web, local environment or admin only) that shows every component in en and ar.

## 6. Platform notes

### Expo app
- Put tokens in one theme module (extend the existing one if there is one) and use them everywhere; no stray hex values in screens.
- Load the fonts with `expo-font` (for example the `@expo-google-fonts` packages for Readex Pro and Amiri; check the package names) and keep the splash screen up until they load.
- Use `react-native-safe-area-context` for top and bottom spacing.
- Draw rings, the star pattern and icons with `react-native-svg` (rings with `strokeDasharray`, since React Native has no conic gradient).
- Make the press base a darker layer or bottom border, not `elevation` blur.
- Build a custom `tabBar` for the existing navigator (expo-router `Tabs` or React Navigation).
- RTL: use `start`/`end` style props. Switching direction with `I18nManager` needs an app reload, so follow whatever the repo already does.

### Laravel web portal
- Detect the front end (Blade, Livewire, Inertia with Vue or React, Tailwind or not) and follow it.
- Put the tokens in one place: CSS custom properties based on `lisan2.css`, or a Tailwind theme extension if Tailwind is in use.
- Build reusable components (Blade components or framework components) for section 5.
- Use logical CSS properties (`margin-inline-start`, `inset-inline-end`, `text-align: start`) so `<html dir="rtl">` mirrors everything.
- Every page must work at phone width: the sidebar stacks above the content, toolbars wrap and tables scroll sideways.
- Don't change route auth or permissions.

## 7. Arabic, RTL and languages

- Every screen works in English and Arabic. Arabic mirrors the whole layout. `mobile-11-home-arabic-rtl.html` is the RTL reference for all screens.
- The interface languages in the profile are English, Arabic and Urdu. Urdu is also RTL.
- All new interface copy goes through the repo's i18n system, with no hardcoded strings. Add en and ar for every key, and list the Arabic strings that need a native-speaker review.
- Lesson content (phrases, transliteration, translations, accent variants) comes from the content API or database, never from hardcoded strings.
- Numbers use Western digits, as in the design, unless the repo already localises digits.

## 8. Quran track rules (strict)

- Quran text comes **only** from the verified source already in the repo or backend. Never type, generate, paraphrase or "correct" Quran text. If there is no verified source, stop and ask.
- Show āyāt in Amiri (or the repo's existing mushaf font), never in Readex Pro.
- Tajweed colours come only from verified tajweed-annotated data. If there is none, show plain text and hide the colour key. The key must match exactly the colours shown.
- Every translation and tafsir entry shows its source and the reviewer's name. AI-drafted tafsir shows "drafted by AI, reviewed by [scholar]" and is never shown before review. Use the existing review flag if there is one; otherwise ask.
- Reciter audio comes from the existing licensed source.
- Emerald and gold are used only in the Quran track. Never put points pop-ups, confetti or promotions over verses.

## 9. Safety, kids and gamification

- **Quiet mode** removes confetti, praise and streak reminders everywhere.
- **Leaderboard opt-out** hides the user from every board. Names always show as first name plus initial.
- **Under 13s:** friend requests and contests are off by default. Social play needs parent approval through the consent card. There is no open chat with strangers anywhere.
- Teacher gender preference and women-only / men-only groups are real filters on the live sessions screen.
- AI is always labelled: the banner at the top of the chat and the "AI" avatar on each AI message.
- Quiz results are never behind a paywall.

## 10. Accessibility

- Use real buttons, links, radios and switches (on mobile: `accessibilityRole`, `accessibilityLabel`, `accessibilityState`). Never make a plain `View` or `div` act as a button.
- Touch targets are at least 44×44.
- Text meets AA contrast. Never use colour alone to carry meaning: correct, incorrect and status always pair an icon or word with the colour.
- Every icon-only button has a label. Radio options are grouped. Switches report on/off.
- Respect reduce-motion. Larger text sizes may wrap but must not clip.

## 11. Screen map

Status comes from `00-overview.html`. **Built** = exists, restyle only. **Designed** = new UI; build it after Phase 0 approval and wire it to existing APIs where you can, otherwise stub it behind a flag. **Later** = UI shell behind a flag, off by default.

| Reference | Screen | Status | Notes |
|---|---|---|---|
| mobile-01 | Onboarding: pick an accent | Built | 5 accent rows plus "See all 9"; each row has a sample greeting and a play button |
| mobile-02 | Home tab | Built (voice commands Later) | Continue card, daily goal ring, level, path timeline, voice hint |
| mobile-03 | Speaking lesson step | Built (accent switch) · Designed (reviewer label) · Later (speech scoring) | Accent switch is a segmented control; Listen, Hold to speak, Slow down; feedback card; optional tip |
| mobile-04 | Quiz result | Built | Score ring, points, level progress, answers (correct and missed), "See all 5" |
| mobile-05 | Leaderboard | Built (class/global, opt-out) · Later (friends/school boards, contests, invites) | Podium, list, contest card, Invite and Hide me |
| mobile-06 | AI roleplay tutor | Later | Shell only, behind a flag; AI labelling is required |
| mobile-07 | Live sessions | Designed (payments Later) | Upcoming session, filters, expert cards, time slots, Book |
| mobile-08 | Kids mode | Designed | Adventure card, Match it, Say it, Team up, parent lock |
| mobile-09 | Quran reader | Designed | Section 8 applies in full |
| mobile-10 | Profile and settings | Built (accent, language, opt-out) · Designed (quiet mode, grace days, teacher preference, family profiles) · Later (offline packs) | |
| mobile-11 | Home in Arabic | Built | RTL reference |
| web-1 | Landing | Built | Plan prices come from config; never write a price into code |
| web-2 | Learner dashboard | Built (certificates Later) | |
| web-3 | Speaking lesson | Built (scoring Later) | |
| web-4 | Teacher and parent view | Designed | Teacher/Parent switch, KPIs, per-skill table with numbers, consent card |
| web-5 | Embassy portal | Designed (Arabic app only) | Per-tenant branding, KPIs, attendance chart, levels, cohorts |

## 12. Phases and progress checklist

Copy this checklist to `docs/design-v2/PROGRESS.md` and tick items as you go.

**Phase 0: Explore and plan (no code changes)**
- [ ] Map the repo: where the web portal and the Expo app live, their stacks, styling approach, i18n, navigation, icon library, test and lint commands
- [ ] Match each reference screen to an existing route or screen file, or mark it "new"
- [ ] List backend gaps for Designed and Later items (no migrations yet)
- [ ] Write `docs/design-v2/PLAN.md` and `docs/design-v2/PROGRESS.md`
- [ ] **Stop and wait for approval**

**Phase 1: Foundations**
- [ ] Tokens in both apps (one source each)
- [ ] Fonts loaded (Readex Pro, Amiri)
- [ ] Logo mark and star pattern
- [ ] RTL plumbing and i18n key structure

**Phase 2: Shared components**
- [ ] Mobile components and the UI-kit screen
- [ ] Web components and the UI-kit page

**Phase 3: Mobile, Built screens**
- [ ] Tab bar with centre mic
- [ ] 01 Pick an accent · [ ] 02 Home · [ ] 03 Speaking lesson · [ ] 04 Quiz result · [ ] 05 Leaderboard · [ ] 10 Profile · [ ] 11 Arabic home

**Phase 4: Mobile, Designed and Later screens**
- [ ] 07 Live sessions · [ ] 08 Kids mode · [ ] 09 Quran reader · [ ] 06 AI tutor shell (flag off)

**Phase 5: Web, Built pages**
- [ ] Landing · [ ] Learner dashboard · [ ] Speaking lesson

**Phase 6: Web, Designed pages**
- [ ] Teacher and parent view · [ ] Embassy portal

**Phase 7: Arabic and accessibility pass**
- [ ] Every screen checked in ar (mirrored) and en
- [ ] Targets, labels, contrast and focus order checked

**Phase 8: QA**
- [ ] Lint, type-check and tests pass
- [ ] Both apps run; each screen compared side by side with its reference file, and differences fixed
- [ ] Remaining gaps and follow-ups listed

## 13. Definition of done

- Every element in the reference screens exists, and nothing working today was removed.
- Tokens are used everywhere, with no stray hex values in screens.
- English and Arabic both work, and Arabic is fully mirrored.
- AA contrast, 44px targets and labelled controls throughout.
- No sample people, numbers or prices in production code.
- Quran rules in section 8 are met.
- Lint, type-check and tests pass, and `PROGRESS.md` is fully ticked or every open item says why.

## 14. How to report back

At the end of each phase, reply in exactly this shape:

```
Phase N done
- [x] item
- [ ] item (blocked: reason)
Changed files: ...
Needs your decision: ...
```
