# T-421 Lisan: Expo mobile app blueprint

> Audience: CTO and engineers. Status: Milestone 1 build, in `mobile/`. Stack: Expo SDK 58 · React Native 0.88 · React 19.3 · TypeScript.
> Contract: `backend/routes/api.php` + `backend/app/Http/Resources/*` (base `/api/v1`, Sanctum bearer token).

---

## 1. Stack & libraries

| Concern | Choice | Notes |
|---|---|---|
| Framework | **Expo SDK 58**, managed workflow / CNG | No `ios/` or `android/` folders are committed; native config lives in `app.json` |
| Navigation | **expo-router 58** (file-based) | `Stack` + `Stack.Protected` auth guard, JS bottom tabs (`expo-router/js-tabs`) |
| Server state | **@tanstack/react-query 5** | Caching, pull-to-refresh, optimistic "lesson complete", polling for unread badges |
| HTTP | Small typed `fetch` wrapper (`src/api/client.ts`) | `Accept: application/json`, `Accept-Language`, `?lang=`, bearer token, 422 → `ApiError.errors`, 401 → logout |
| Auth storage | **expo-secure-store** (Keychain/Keystore); AsyncStorage on web | Token only; preferences in AsyncStorage |
| i18n / RTL | **i18next + react-i18next**, **expo-localization**, `I18nManager` + **expo-updates** reload | `en` and `ar` resource files, typed so both have the same keys |
| Fonts | **@expo-google-fonts/inter** + **ibm-plex-sans-arabic** | Falls back to the system font if loading fails |
| Icons | **@expo/vector-icons** (Ionicons, outline) | Directional icons are mirrored in RTL |
| Payments | **expo-web-browser** `openAuthSessionAsync` + **expo-linking** | Alinma Pay hosted checkout in the system browser (required for Apple Pay) |
| Live classes | `expo-web-browser` / `Linking` | Opens the Jitsi `join_url` |
| Real-time chat | **pusher-js** (+ `@react-native-community/netinfo`) → Laravel Reverb | Behind a flag; polling every 4 s always runs |
| Invoices | **expo-file-system** (`File.downloadFileAsync` + `preview()`), **expo-sharing** fallback | The PDF endpoint needs the token, so the app downloads it first and then opens it |

Quality gates: `npx tsc --noEmit` (strict, typed routes), `npx expo lint` (React Compiler rules), `npx expo-doctor` (20/20 checks pass), `npx expo export --platform web`.

## 2. Folder structure

```
mobile/
├─ app.json                 scheme "lisan", RTL support, plugins
├─ .env.example             EXPO_PUBLIC_* config
└─ src/
   ├─ app/                  routes only (expo-router)
   │  ├─ _layout.tsx        fonts, i18n init, QueryClient, AuthProvider, protected Stack
   │  ├─ +native-intent.tsx drops a duplicate payment deep link during checkout
   │  ├─ (auth)/            welcome (onboarding), login, register
   │  ├─ (tabs)/            index (Home), courses, live, chat, profile
   │  ├─ course/[slug].tsx  checkout.tsx  payment-result.tsx
   │  ├─ enrollment/[id]/index.tsx  enrollment/[id]/lesson/[lessonId].tsx
   │  └─ conversation/[id].tsx
   ├─ api/                  client.ts · endpoints.ts · hooks.ts · types.ts
   ├─ auth/AuthProvider.tsx session restore, login/register/logout, 401 handler
   ├─ components/           Text, Button, Icon, Card/Pill/TrackBadge/ProgressBar…, SessionCard, CourseCard, States
   ├─ hooks/                useJoinSession, useNow (countdowns)
   ├─ i18n/                 en.ts · ar.ts · index.ts (setLanguage, useDirection)
   ├─ lib/                  config · format · payments · realtime · invoices · storage
   └─ theme/                brand tokens (colours, track palettes, spacing, radius, type scale)
```

## 3. Navigation tree

```
Root Stack (src/app/_layout.tsx)
├─ [signed out] (auth) Stack
│   ├─ welcome            language → track (Pro | Quran) → learner type
│   ├─ login
│   └─ register           sends locale, learner_type and preferred_track_id
└─ [signed in]
    ├─ (tabs)
    │   ├─ index          Home
    │   ├─ courses        Catalog (Pro | Quran)
    │   ├─ live           Upcoming / Past
    │   ├─ chat           Conversations (unread badge on the tab)
    │   └─ profile        Details, language, learner type, orders, invoices, sign out
    ├─ course/[slug]      → checkout?cohortId&slug → payment-result
    ├─ enrollment/[id]    → enrollment/[id]/lesson/[lessonId]
    └─ conversation/[id]
```

`Stack.Protected` swaps the two groups when the auth state changes, so no screen has to redirect by hand.

## 4. Screens

| Screen | Purpose | API |
|---|---|---|
| Welcome / onboarding | 3 steps: app language (switches RTL immediately), big coloured track cards, learner type (professional / child via institute / general). Progress is saved, so it resumes after the language reload | `GET tracks` |
| Login / Register | Inline 422 field errors and network errors | `POST auth/login`, `POST auth/register` |
| Home | Greeting; featured **next live class** card with countdown and Join; my courses with progress bars; quick links | `GET enrollments`, `GET live-sessions?scope=upcoming`, `POST live-sessions/{id}/join` |
| Courses | Segmented **Lisan Pro / Lisan Quran** control. Each track has its own colour, hero and ornament; level chips; search; cards show level, weeks, lessons, next cohort and **price incl. VAT** ("SAR 1,380") and an "Enrolled" tag | `GET courses?track=&level=&q=` |
| Course detail | Track-coloured hero (EN + AR titles), about, outcomes, **syllabus accordion**, **cohort picker** (schedule_label, start date, seats_left, tutor and headline), sticky Enroll CTA (or "Go to my course") | `GET courses/{slug}` |
| Checkout | Creates or reuses a pending order, then shows the summary (subtotal, **VAT 15%**, total) and the method picker (**mada, Visa, Mastercard, Apple Pay on iOS only**) and the Pay button | `POST orders`, `POST orders/{n}/checkout` |
| Payment result | Polls until captured, failed or timed out. Shows success ("You're enrolled!" → course), failure (reason + retry) or "still processing" (check again) | `GET payments/{id}` (or `GET orders/{n}` on cold start) |
| Live | Upcoming / Past sessions with status dot (pulsing "Live now"), local date and time, tutor, Join (enabled from 10 min before start), recording link | `GET live-sessions`, `POST …/join` (409 shown as a message) |
| Chat | Conversation list: group or direct, last message preview, time, **unread badge** | `GET conversations` (polled every 15 s) |
| Conversation | Own messages aligned to the end, "Tutor" tag on tutor messages, optimistic send with tap-to-retry, load older messages, mark as read, polling with `after_id` every 4 s, optional Reverb | `GET/POST conversations/{id}/messages`, `POST …/read` |
| Enrollment (My course) | Progress header, tutor, **Message tutor** (creates a direct thread), class chat, upcoming sessions, modules → lessons with tick-to-complete, materials, past sessions | `GET enrollments/{id}`, `POST conversations/direct`, `POST …/lessons/{id}/complete` |
| Lesson | Module, title, duration, video link, content, Mark complete, Next lesson | (from the enrollment cache) |
| Profile | Avatar, editable name and phone, **language switch**, learner type, preferred track, **orders** with status pills, **tax invoices** (open PDF), sign out, version and server | `PATCH me`, `GET orders`, `GET invoices`, `GET invoices/{n}/pdf` |

Every list has loading, empty and error (retry) states and pull-to-refresh.

## 5. RTL configuration

- `app.json`: `"extra": { "supportsRTL": true }` (read by Expo Go) **and** the `expo-localization` plugin with `{ supportsRTL: true, supportedLocales: ["en","ar"] }`. In SDK 58 the plugin sets `android:supportsRtl` and the iOS `ExpoLocalization_supportsRTL` in development and production builds.
- Language resolution: saved preference, then the device locale (`expo-localization`). It is stored in AsyncStorage (`lisan.prefs`) and also sent to `PATCH me {locale}` from Profile.
- Switching (`src/i18n/index.ts → setLanguage`): persist the choice, call `i18n.changeLanguage`, `I18nManager.allowRTL(true)` and `I18nManager.forceRTL(isAr)`, then `Updates.reloadAsync()`. If that fails, the app tries `DevSettings.reload()` in dev and otherwise shows an Alert asking the user to restart (Expo Go fallback). On web it sets `<html dir lang>` and the layout switches without a reload.
- Styling rules: only `marginStart/End`, `paddingStart/End`, `start/end` and `borderTopStartRadius` are used; there is no `left` or `right` anywhere. `flexDirection: 'row'` flips automatically. `<Icon directional>` mirrors arrows, chevrons and "send" with `scaleX: -1`.
- Typography: Arabic uses IBM Plex Sans Arabic, one step larger with taller line-height, and Arabic text is never letter-spaced. Prices and dates use Western digits in both languages (`ar-u-nu-latn`), for example `1,380 ر.س`.
- Server strings: the app sends `Accept-Language` **and** `?lang=`, because the backend ranks the signed-in user's saved locale above Accept-Language (see §10).

## 6. Payments (Alinma Pay hosted checkout) deep-link flow

```mermaid
sequenceDiagram
  participant App
  participant API as Laravel API
  participant GW as Alinma Pay (hosted page)
  App->>API: POST /orders {cohort_id}  (reuses a pending order)
  App->>API: POST /orders/{n}/checkout {method, return_url = lisan://payment-result}
  API-->>App: payment {id, checkout_url}
  App->>GW: WebBrowser.openAuthSessionAsync(checkout_url, return_url)
  GW->>API: return page / webhook
  API-->>App: redirect to app_return?order=…&status=…  (closes the auth session)
  loop every 2 s, up to 60 s
    App->>API: GET /payments/{id}  (syncs from the gateway)
  end
  App->>App: captured → "You're enrolled!" · failed → retry · timeout → "Still processing"
```

- `return_url = Linking.createURL('/payment-result')`. This is `lisan://payment-result` in builds and `exp://…/--/payment-result` in Expo Go.
- The system browser session is required so that Apple Pay works (an in-app WebView can't show Apple Pay).
- On Android the redirect also reaches Expo Router. `+native-intent.tsx` drops that duplicate while a checkout is in flight. On a **cold start** from the link, the result screen polls `GET orders/{n}` instead.
- If the user closes the browser, the app checks the payment once more before showing "cancelled", in case they had already paid.
- On success the app refreshes enrollments, orders, invoices, live sessions and conversations.

## 7. Real-time chat

- **Polling always runs**: `GET conversations/{id}/messages?after_id=<last>` every 4 s while a conversation is open, and the list every 15 s (30 s for the tab badge).
- **Optional Reverb** (`EXPO_PUBLIC_REALTIME_ENABLED=true`): pusher-js connects to `wsHost/wsPort` with `channelAuthorization.customHandler` → `POST {API_ORIGIN}/api/broadcasting/auth` with the bearer token. It subscribes to `private-conversations.{id}` and binds `message.sent` and `.message.sent`. Messages are merged by id, so polling and sockets never show duplicates. A "Live" pill appears in the header once the subscription succeeds.
- Sending is optimistic (temporary negative id). A failed message turns red and can be tapped to retry.

## 8. Environment config

| Variable | Default | Purpose |
|---|---|---|
| `EXPO_PUBLIC_API_URL` | Android emulator `http://10.0.2.2:8421`; web/iOS sim `http://localhost:8421` | API origin (no `/api/v1`) |
| `EXPO_PUBLIC_REALTIME_ENABLED` | `false` | Enables Reverb |
| `EXPO_PUBLIC_REVERB_KEY` / `_HOST` / `_PORT` / `_SCHEME` | – / API host / `8080` / `http` | Reverb connection |

Copy `.env.example` to `.env`. For a physical phone, use the computer's LAN IP and `php artisan serve --host=0.0.0.0`.
For production, set these per EAS build profile (`eas.json` → `env`) or with EAS environment variables.

## 9. How to run

| Target | Command | Notes |
|---|---|---|
| Expo Go (phone) | `npx expo start` → scan the QR code | All modules used are in Expo Go. The RTL switch reloads through expo-updates or the dev reload |
| Android emulator / iOS simulator | `npx expo start` → `a` / `i` | API defaults work without a `.env` |
| Web | `npx expo start --web` or `npx expo export --platform web` | Uses AsyncStorage for the token. The checkout opens a popup |
| Internal build (testers) | `npx eas-cli@latest build --profile preview --platform all` | Needs `eas.json` (to add): `development` (dev client), `preview` (internal distribution), `production` |

Demo learner: `student@lisan.test` / `password`. Tip: `PHP_CLI_SERVER_WORKERS=4 php artisan serve`, because the single-threaded dev server queues the app's parallel requests.

## 10. Known API gaps (worked around in the app)

1. **`POST orders/{n}/checkout` returns 500**: `Route [checkout.return] not defined`. The web routes `checkout.return` and `checkout.show` don't exist yet, so payment can't be tested end to end yet. The app shows the error and lets the user retry.
2. **Locale priority**: SetLocale ranks the user's saved locale above `Accept-Language`. The app adds `?lang=` to every call. Recommendation: let Accept-Language win for `api/*`.
3. **Invoice PDF requires a bearer token**, so it can't be opened as a plain URL. The app downloads it, then previews or shares it. Recommendation: a signed temporary URL (`URL::temporarySignedRoute`).
4. **`GET courses/{slug}` doesn't say if the viewer is enrolled.** The app cross-checks `GET enrollments`. Recommendation: `is_enrolled` / `enrollment_id` when a token is sent.
5. **`GET enrollments` → `next_session`** doesn't include `tutor` or `cohort`, so Home uses `GET live-sessions?scope=upcoming` instead.
6. **Live session `title` and `agenda` are not localised** ("Week 4 live class" is shown in Arabic mode too). Arabic seed summaries repeat the title (the app hides duplicates).
7. No **push-token** endpoint, no **password reset** endpoint, and no `GET payments?order=` to find the latest payment for an order on cold start (the app falls back to `GET orders/{n}`).
8. Debug traces are returned in JSON errors (`APP_DEBUG=true`). Make sure this is off outside local.

## 11. Next steps to store release

1. **EAS setup**: `eas init`, add `eas.json` (development / preview / production), set the `ios.bundleIdentifier` and `android.package` already in `app.json` (`academy.lisan.app`, to be confirmed), and replace the placeholder icon and splash with the Lisan ل mark.
2. **Apple Pay**: create an **Apple Merchant ID** (e.g. `merchant.academy.lisan`), and have Alinma Pay register the merchant domain and payment processing certificate. Because checkout is hosted, Apple Pay runs on the gateway's page in Safari or an `ASWebAuthenticationSession`, so no in-app PassKit entitlement is needed unless we move to native Apple Pay later.
3. **Universal / App Links**: serve `apple-app-site-association` and `assetlinks.json` from the web domain and use an `https://` return URL instead of the custom scheme. This is safer and avoids scheme hijacking.
4. **Push notifications**: add `expo-notifications`, store the Expo push token through a new `POST me/devices` endpoint, and send pushes from Laravel for class reminders (10 min before), new tutor messages and payment receipts. Configure APNs and FCM with EAS credentials.
5. **OTA updates**: run `eas update` on channels mapped to the build profiles. The RTL reload already uses expo-updates.
6. **Hardening**: Sentry (`@sentry/react-native`), analytics, offline caching (React Query persister), a dark-mode token set (phase 2), and accessibility checks with VoiceOver and TalkBack in both directions.
7. **Store assets**: bilingual screenshots for the Pro and Quran tracks, privacy nutrition labels (email, name, purchases), and a children's-data review for the "child via institute" learner type.
8. **Submit**: `eas submit -p ios` (TestFlight) and `eas submit -p android` (internal testing track).
