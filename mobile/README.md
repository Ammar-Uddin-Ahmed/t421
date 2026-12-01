# Lisan mobile app (Expo)

React Native (Expo SDK 58, expo-router) app for **Lisan Pro** and **Lisan Quran**. The full blueprint is in
[`../docs/05-expo-app-blueprint.md`](../docs/05-expo-app-blueprint.md).

## Run

```bash
cp .env.example .env          # set EXPO_PUBLIC_API_URL (see below)
npm install
npx expo start                # press a (Android), i (iOS), w (web), or scan the QR code with Expo Go
```

API origin defaults (when `EXPO_PUBLIC_API_URL` is not set):

| Target | Default |
|---|---|
| Android emulator | `http://10.0.2.2:8421` |
| iOS simulator / web | `http://localhost:8421` |
| Physical phone (Expo Go) | set `EXPO_PUBLIC_API_URL=http://<your-LAN-IP>:8421` and run `php artisan serve --host=0.0.0.0` |

### Android phone over ADB (recommended)

`adb reverse` tunnels the phone's `localhost` ports to this PC, so no LAN IP, `--host=0.0.0.0` or firewall rule is needed:

```bash
adb pair <phone-ip>:<pairing-port>   # wireless debugging; or plug in USB
adb connect <phone-ip>:<port>        # if `adb devices` doesn't list the phone yet
npm run start:adb                    # reverses 8081 (Metro), 8421 (API), 8080 (Reverb), then opens Expo Go
```

Keep `EXPO_PUBLIC_API_URL=http://localhost:8421` for this. Re-run `npm run adb:reverse` after the phone reconnects.

Demo learner: `student@lisan.test` / `password`.

Tip: `php artisan serve` handles one request at a time. Set `PHP_CLI_SERVER_WORKERS=4` before starting it so the app's parallel requests don't queue.

## Checks

```bash
npx tsc --noEmit
npx expo export --platform web
```

## Layout

- `src/app` holds the routes (expo-router). `(auth)` contains the onboarding, login and register screens, `(tabs)` contains Home, Courses, Live, Chat and Profile, and the stack screens are the course detail, checkout, payment result, enrollment, lesson and conversation screens.
- `src/api`: typed fetch client, endpoint functions, React Query hooks and response types
- `src/auth`: session (Sanctum token in SecureStore, or AsyncStorage on web)
- `src/i18n`: i18next `en` / `ar` resources plus the language and RTL switch
- `src/theme`: brand tokens (colours, spacing, radius, type)
- `src/components`: UI kit (Button, Card, TrackBadge, SessionCard, CourseCard, and others)
- `src/lib`: config, formatting, payments deep-link flow, Reverb real-time, invoice PDF
