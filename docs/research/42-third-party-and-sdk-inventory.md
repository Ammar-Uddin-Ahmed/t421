# 42 - Third-party services and SDK inventory (F-090)

Date: 2026-12-10. Scope: all four surfaces: Lisan Pro and Lisan Quran websites (one Laravel backend), Lisan Pro and Lisan Quran mobile apps (one Expo codebase, two builds), plus the admin and tutor panels. Method: read `mobile/package.json` and `backend/package.json`, searched every view, script, stylesheet and mobile source file for external hosts, and read how each package is used. Nothing was intercepted on a device, so this is a code inventory, not a network capture (see "Not verified").

Published to users at `/third-parties` on both websites (source: `backend/config/third_parties.php`). `ThirdPartyInventoryTest` fails if a page or mobile screen references a host that is not on the published list, if a tracking or advertising package is added, or if Google Fonts comes back.

## 1. Result

- **No advertising, analytics, tracking, attribution or crash-reporting SDK** in any of the four apps or the panels.
- **Removed:** Google Fonts on both websites and both panels. Every page view sent the visitor's IP address and browser details to Google, including parent and child pages. The same font files (SIL Open Font License 1.1, taken from the `@expo-google-fonts` packages already in the repo) are now served from `backend/public/fonts` as WOFF2 (about 1.2 MB for 14 files; a page loads only the weights it uses).
- **Deleted:** `resources/views/welcome.blade.php`, Laravel's stock page. No route served it, but it linked to five outside sites.

## 2. Services the apps can contact

| Service | When | Child or parent flow? | Status |
|---|---|---|---|
| Alinma Pay | Adult course checkout | No | Sandbox only |
| Jitsi Meet (`meet.jit.si`) | Live classes | No: child accounts can never join | **Off** (`live_sessions` gate) |
| YouTube, privacy-enhanced mode (`youtube-nocookie.com`) | Lesson pages whose video is a YouTube link | **Yes**: learners in a child age band can open lessons | On when staff add such a link |
| Vimeo player | Lesson pages whose video is a Vimeo link | **Yes** | On when staff add such a link; no `dnt=1` parameter is sent |
| Tanzil Project | Link on the credits page | Only if followed | Link only |
| Email provider | Verification and reset emails | Parents | Not configured (log mailer) |

**Open issue (needs a decision): video embeds on child-reachable pages.** YouTube's privacy-enhanced mode and Vimeo still contact their servers when the player loads. Ground rule 5 says no trackers in child flows. Options: (a) for child accounts, play only self-hosted video files and hide embeds; (b) add Vimeo's `dnt=1` and show a click-to-load placeholder so nothing loads until someone presses play; (c) both. Recommended: (c). The video code is `app/Support/VideoEmbed.php` (added by the parallel lesson-video session).

## 3. Mobile SDK list (both apps)

| Package | What it does | Network |
|---|---|---|
| `expo`, `expo-router`, `expo-constants`, `expo-linking`, `expo-splash-screen`, `expo-status-bar`, `expo-system-ui`, `expo-symbols`, `expo-glass-effect`, `@expo/ui`, `@expo/vector-icons`, `expo-image` | App framework and UI | None beyond our API |
| `expo-font`, `@expo-google-fonts/*` (Inter, Readex Pro, IBM Plex Sans Arabic, Amiri) | Fonts bundled in the app | None (files ship inside the app) |
| `expo-localization`, `i18next`, `react-i18next` | Language and RTL | None |
| `expo-secure-store`, `@react-native-async-storage/async-storage` | Stores the sign-in token and preferences on the device | None |
| `@tanstack/react-query` | Data fetching from our API | Our API only |
| `expo-web-browser`, `expo-sharing` | Opens payment pages and invoice PDFs | Opens the page the user chose |
| `expo-updates` | Used only to reload the app after a language change | No update server configured (`updates.url` unset) |
| `pusher-js` | Real-time chat over our own Reverb server | Off by default (`EXPO_PUBLIC_REALTIME_ENABLED`) |
| `@react-native-community/netinfo` | Not imported anywhere | None while unused. If used, its default reachability check calls `clients3.google.com`; configure `reachabilityUrl` to our `/up` first |
| `expo-device` | Not imported anywhere | None |
| `react-native-*` (gesture handler, reanimated, screens, safe area, svg, web, worklets) | UI runtime | None |

**Recommended (needs approval, it changes dependencies):** remove the unused `@react-native-community/netinfo` and `expo-device`.

## 4. Backend and panels

- Admin and tutor panels: fonts now self-hosted (`LocalFontProvider`); Filament itself loads no outside scripts.
- Server-side calls: Alinma Pay API (sandbox), outgoing email (not configured), nothing else.
- Default Laravel config files mention AWS SQS and other drivers; none is enabled.

## 5. Not verified

- No traffic capture on a real device or browser (for example with a proxy). Needed before launch, per surface.
- Store-level SDKs added at build time (EAS, store analytics in Google Play Console and App Store Connect) are outside this repo; the store privacy labels must be filled from this list.
- Third-party services used by staff outside the apps (email inbox, file storage) are out of scope.

## Change log
- 2026-12-10: first version (Wave 1, F-090).
