# 23. Offline and low-bandwidth design note (P0-17)

Date: 2026-12-09. Scope: 2 web apps and 2 mobile apps (Quran, Arabic) on one backend; AI and voice are a separate service. This is a design note with options and a recommendation for owner approval; nothing is built or chosen.

Status labels: **Verified** (primary page read, URL and date given), **Partially verified** (fetch summary or part of a page), **Unverified** (no source, or three failed attempts), **Assumption** (our own planning input, to be replaced by a measurement). All URLs seen 2026-12-09 unless stated. No numbers here are invented: every size is either sourced, computed by shown arithmetic from a labelled assumption, or marked "to be measured".

## 1. Current state in the repo (Verified, read directly)
- `mobile/src/lib/features.ts`: flag `offline_packs`, from `EXPO_PUBLIC_FEATURE_OFFLINE_PACKS`, default off. `mobile/src/app/(tabs)/profile.tsx` line 168 shows an "Offline packs" row only when the flag is on, with an empty `onPress`. It is a placeholder.
- `mobile/package.json`: `@react-native-community/netinfo` 12.0.1 is a dependency, but a search of `mobile/src` finds no import of it. It is installed and unused. `@tanstack/react-query` ^5 is used for server state; `@react-native-async-storage/async-storage` 2.2.0 stores small preferences; `expo-secure-store` holds the bearer token (native), AsyncStorage on web (`src/lib/storage.ts`). No `expo-sqlite`, `expo-file-system`, `expo-audio`, MMKV or WatermelonDB.
- `mobile/src/app/_layout.tsx` has a fonts fallback for an offline first launch (Google Fonts); the app has no offline data layer.
- Backend: `GET /api/v1/quran/surahs` and `/quran/ayat` (max 50 ayat per request, `config/quran.php`), `GET lessons/{lesson}/quiz`, `POST lessons/{lesson}/quiz/attempts` (throttle 30/min), `POST enrollments/{e}/lessons/{l}/complete`, `GET me/progress`, chat REST plus Reverb. No sync endpoint, no change token or ETag scheme, no audio, no client-supplied idempotency key found in `routes/api.php`. `GamificationService` makes point awards one-time per subject by a unique key on `point_events` (docblock), so replaying a lesson completion cannot double-award; quiz attempts and phrase completions were not checked for replay safety (Unverified).
- The Tanzil data files are not in the repo (only `backend/database/data/quran/README.md`); the Uthmani XML is downloaded by the owner. Therefore the text size could not be measured here.
- Web is Livewire/Blade plus Expo web export (`export:web`); no service worker or manifest was found by search of the mobile config; the Blade portal was not inspected for one (Unverified).

## 2. What must work offline, per app
Priority: P1 = must work with no network; P2 = should degrade gracefully; P3 = online only.

| Capability | Quran app | Arabic app | Offline level | Notes |
|---|---|---|---|---|
| Quran text and reader (Uthmani, verbatim) | Core | Word links only | P1 | Small; ships with the app binary or first-run download. Tanzil forbids alteration, so the cached copy must be byte-identical and carry the credit line (file 06) |
| Translations, tafsir | Yes | No | P2, per pack | Each source licence applies to the offline copy (section 7) |
| Recitation audio | Yes | No | P2, per surah pack, user-initiated | Largest data item; licence-gated |
| Lessons (text, images) | Yes | Yes | P1 for downloaded courses | Content is versioned; reviewed content only |
| Lesson audio (phrases, accents) | Few | Core | P1 for downloaded lessons | Short clips |
| Quizzes (take offline) | Yes | Yes | P1 for downloaded lessons | Answers must not ship in cleartext if grading is authoritative on the server (section 5) |
| Progress and last-read | Yes | Yes | P1 | Local write first, sync later |
| Queued events (lesson complete, quiz attempt, streak, last-read) | Yes | Yes | P1 | Outbox with idempotency keys |
| Gamification (XP, streak, leaderboards) | Yes | Yes | P2 | Display last known values; server computes; shared XP across apps (file 20) means the server is the source of truth |
| Chat and live sessions | Yes | Yes | P3 | Show history cached read-only; sending requires a connection; Reverb reconnect on resume |
| Voice scoring and AI tutor | Later | Later | P3 | Needs the separate service. Record locally and upload when online is a possible later option; on-device ASR is not assumed |
| Payments, enrolment, parent consent | Yes | Yes | P3 | Never queued offline |

Weak-network (not offline) requirements: small JSON payloads, request timeouts and retry with backoff, no blocking spinners on cached screens, resumable downloads, ability to pause on mobile data and download on Wi-Fi only. The target device and network profile (RAM, free storage, 2G/3G share) is an owner input and **Unverified**; no market data was gathered.

## 3. Data sizes
### 3.1 Quran text
- 6,236 verses and 114 surahs: counts from the project's own importer config (`config/quran.php`) and consistent with the metadata file (Verified in repo, file 06 and the data README).
- Uncompressed and gzip size of the Uthmani text: **to be measured** after the owner commits the file (`ls -l`, `gzip -c file | wc -c`). Tanzil's download page lists formats (Text, Text with aya numbers, XML, SQL) but no file sizes (https://tanzil.net/download/, 2026-12-09, Verified that no size is given). Planning assumption only: single-digit megabytes or less uncompressed for the text alone; **Assumption, replace with the measurement**. Per-surah JSON packs would be smaller than the whole and gzip well (Arabic text with repeated diacritics; ratio not measured).

### 3.2 Recitation audio (computed, not looked up)
Size = bitrate x duration. For constant bitrate MP3 or AAC: 32 kbps = 4 KB/s = 0.24 MB/min; 64 kbps = 8 KB/s = 0.48 MB/min; 128 kbps = 16 KB/s = 0.96 MB/min (arithmetic: kbps x 1000 / 8 bytes per second x 60). Which reciters and bitrates will be licensed is **not known**. EveryAyah's pages did not show bitrate or terms in my fetch (https://everyayah.com/, 2026-12-09; status page returned 404): Unverified. Quran Foundation audio specifics were not read beyond file 06.

| Scenario (duration is an Assumption) | 32 kbps | 64 kbps | 128 kbps |
|---|---|---|---|
| 1 hour of audio | 14.4 MB | 28.8 MB | 57.6 MB |
| Whole Quran if total recitation is 8 hours (Assumption; real value depends on the reciter and must be taken from the licensed catalogue) | 115.2 MB | 230.4 MB | 460.8 MB |
| One 10-minute surah pack | 2.4 MB | 4.8 MB | 9.6 MB |

Per-surah pack size = surah recitation minutes x MB/min above, plus text, translation and tafsir JSON for that surah (to be measured). Design implication: ship text; make audio per-surah, user-initiated, with a visible size estimate and a cap.

### 3.3 Lessons, quizzes, images
Not knowable now (no course content at scale in the repo). Pack budget is a design input: Assumption to set a per-course pack cap and measure against real courses in Phase 2.

## 4. Local storage options (Expo / React Native)
| Option | What it is (official) | Fit | Constraints |
|---|---|---|---|
| expo-sqlite | SQLite on Android, iOS, macOS, tvOS, web, Expo Go; sync and async APIs; prepared statements; SQLCipher option; AsyncStorage-compatible `expo-sqlite/kv-store`. https://docs.expo.dev/versions/latest/sdk/sqlite/ (2026-12-09). Verified | Strong default: relational store for text, lessons, outbox; official, SDK-versioned (~58.0.18 recommended for SDK 58); works in Expo Go except SQLCipher | SQLCipher not in Expo Go; without the native build `PRAGMA key` silently does nothing (check `PRAGMA cipher_version`); web needs WASM, COEP/COOP headers; no FTS on the prebuilt web build; heavy sync calls block the JS thread |
| WatermelonDB | Reactive DB on SQLite for React and React Native, lazy loading, "Offline-first" with sync to your own backend. https://watermelondb.dev/docs (2026-12-09). Partially verified (page does not state Expo support or setup; protocol details not read) | Useful if large local datasets with reactive lists; has a defined pull/push sync protocol | Page gives no Expo guidance; adds a schema and native setup; more moving parts. Expo compatibility **Unverified** |
| MMKV (react-native-mmkv v4) | Fast key-value store, Nitro Modules, optional AES-128/256 encryption, needs RN 0.76+, `expo prebuild`. https://github.com/mrousavy/react-native-mmkv (2026-12-09). Partially verified (Expo Go not mentioned) | Settings, small caches, flags | Key-value only; not for relational or large content; needs a dev build |
| AsyncStorage | Already in repo (2.2.0) | Preferences only | Not for content |
| expo-file-system | Files; `File.createDownloadTask()` with pause, `resumeAsync()`, `savable()` / `fromSavable()` to resume after persistence; legacy `createDownloadResumable` is deprecated (import from `expo-file-system/legacy`); iOS background session via `sessionType` (default `background`, iOS only); the JS task is not restored after app termination. https://docs.expo.dev/versions/latest/sdk/filesystem/ (2026-12-09). Verified (fetch summary) | Audio and image packs, resumable | Must persist `savable()` state ourselves; Android ignores `sessionType`; app may be killed mid download |
| expo-audio | Playback and recording; `enableBackgroundPlayback` default true; lock-screen controls; `downloadFirst` saves to tmp which the system may purge; recordings default to cache. On Android, background playback stops after about 3 minutes without lock-screen controls (OS limitation as quoted). https://docs.expo.dev/versions/latest/sdk/audio/ (2026-12-09). Verified (fetch summary) | Quran audio playback and voice recording | Cache and tmp are evictable, so persistent offline audio must be moved to a documents-type directory we manage |

Query layer: TanStack Query is already present. It has persistence plugins, but I did not read them in this run (Unverified); the simpler option is to keep server state in TanStack Query and own offline content in SQLite.

## 5. Sync, conflicts and queued events: design options
Treat three data classes separately.
1. **Reference content** (Quran text, lessons, quizzes, audio): server to device only. Use a manifest of packs with a version, a content hash and the licence expiry date per pack. Conflict-free. Updates replace the whole pack atomically; keep the old pack until the new one is verified (hash).
2. **Learner-generated state** (last-read, progress, quiz attempts, streak events): device to server. Use an **outbox**: each event gets a client-generated UUID and a client timestamp and is stored in SQLite before the network call. Replay in order. The server must treat the UUID as an idempotency key (a new column and header; does not exist today, see section 1). Server computes XP and streaks; the client only shows provisional values. Last-write-wins is acceptable for last-read and preferences (per field, server time as tie-break); progress is a set (union, never delete); XP is derived, never client-asserted. For a shared-XP, per-app-progress model (file 20) each event carries the app profile id.
3. **Shared conversation data** (chat): online only for sending; cached history read-only. Do not queue chat offline for children's accounts without moderation design (file 12/13).

Quizzes offline: either (a) ship questions without answers and grade on the server when back online (safe for assessments, delayed feedback), or (b) ship answers for practice quizzes only and mark them not-for-credit. Anti-cheat for graded exams is an owner product decision.

Sync trigger design: on app start, on connectivity regained (NetInfo is already a dependency; its use would be new work), and on a timer while foregrounded. Backoff with jitter; cap batch size; server returns per-event result so the client can drop accepted events and surface rejected ones.

Alternatives: (A) hand-rolled outbox plus pack manifest on expo-sqlite (smallest surface, matches the REST API); (B) WatermelonDB with its sync protocol (more structure, schema coupling, Expo path unverified); (C) a third-party sync SaaS or CRDT engine (not researched; adds a vendor holding child data; Unverified). Conflict-free design in section 5 means CRDTs are not obviously needed.

## 6. Resumable downloads and device limits
- Resumable downloads: the Expo `DownloadTask` supports pause/resume and state persistence but loses the in-memory task on termination (Verified above); store `savable()` after each progress tick and resume on next launch. Server must support HTTP `Range` and stable URLs or ETags; Laravel static file hosting behind nginx or a CDN supports ranges, the app code does not today (Unverified for our hosting). Verify each pack with its SHA-256 after download.
- Free storage on low-end devices: a number for typical free space is **Unverified** (no source retrieved). Design rules: show size before download; check free space via `expo-file-system`/`expo-device` before starting (API not re-checked here); a global offline cap setting; "delete pack" per surah; never auto-download audio on mobile data.
- Eviction: OS may clear cache directories (Expo audio notes above). Store packs in the documents directory, not cache.

## 7. Licence implications (blocking for audio, translation, tafsir)
- **Quran Foundation Content API** (https://api-docs.quran.foundation/legal/developer-terms/, read 2026-12-09, recorded in file 06, Verified): default caching maximum 1 week; offline copy only through Content Sync with sync at least every 7 days; no sublicensing or redistribution of content or raw data, including downloadable data files and asset packages; attribution required (reciter for audio); no training, fine-tuning or evaluating ML models on its content. Consequence: **a long-lived offline pack built from QF content is not allowed unless it uses Content Sync and checks in weekly**; an offline pack that persists for a school with no connectivity for weeks conflicts with the 7-day rule. Written confirmation of applicability is on the P0-14/P0-15 list.
- **Tanzil text** (https://tanzil.net/docs/text_license, file 06, Verified): verbatim only, credit and link, keep the copyright notice; the offline copy and any cached or compressed form must stay unaltered text. Normalised search indexes (existing `QuranTextNormaliser`) must be derived data kept separate and never displayed as the Quran text.
- **QUL datasets**: per-resource licence; check each resource before bundling (file 06; Partially verified).
- **Audio**: any reciter's recording is copyrighted by its holder; redistribution as app downloads needs written permission per reciter. EveryAyah terms were not found (Unverified). Do not bundle audio into the app binary until written licence exists. Streaming from our own CDN is still redistribution if the licensor says so; read each licence.
- Pack manifest should carry `licence_id`, `attribution`, `max_offline_age` and `expires_at`; the app deletes or locks an expired pack.
- Store review: an app-store bundle containing licensed content makes a revocation hard to enforce; prefer post-install downloads. Store policy not researched (Unverified).

## 8. Privacy implications (child data on device)
- Sources: file 13 (child safety and privacy framework) covers COPPA, GDPR, UK Children's Code and PDPL. Offline queues hold learner events (what a child studied, when, progress) and possibly audio recordings of a child's voice. Treat recordings as sensitive (biometric-like) data; do not store them longer than needed (file 12).
- Rules to carry into the DPIA (P0-09): minimum data on device; the auth token in `expo-secure-store` (existing); local DB encryption via SQLCipher is possible with expo-sqlite but only in a dev or production build, not Expo Go (Verified), and encrypted-at-rest by the OS is not the same as app-level encryption; clear everything on sign-out and on parental consent withdrawal; no analytics SDK in child profiles; no third-party crash or sync SDK that receives learner events without a processor agreement.
- Shared devices (families, classrooms): store data per user id; require re-auth to open another child's profile; do not cache another child's data in a shared key.
- Web: localStorage/IndexedDB are origin-scoped and readable by anyone with device access; for child accounts avoid storing identifying data on shared browsers.
- Backups: Android and iOS device backups may copy app data; decide whether pack files are excluded (not researched; Unverified).

## 9. Web offline (service worker and PWA)
- Service workers with the Cache API give offline pages and assets; caches are evictable and user-clearable; precache failure fails the install; old caches should be cleaned on `activate`. https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Caching (2026-12-09). Verified (fetch summary). The page does not cover audio range requests or opaque responses; those need a separate check (Unverified).
- Quotas: web storage 5 MiB local plus 5 MiB session per origin; Firefox best-effort is the smaller of 10% of disk or 10 GiB; Chromium up to 60% of disk; Safari about 60% of disk for browser apps. Safari proactively deletes script-created data after seven days of browser use with no user interaction (when cross-site tracking prevention is on). `navigator.storage.persist()` can request persistent storage. https://developer.mozilla.org/en-US/docs/Web/API/Storage_API/Storage_quotas_and_eviction_criteria (2026-12-09). Verified (fetch summary).
- Implication: web can offer offline reading of text and lessons, but a school or child using iOS Safari may lose data after a week of non-use; large audio packs on web are a poor fit. Treat web offline as P2: cached shell, reader text, last lesson; audio streaming only. SQLite on web (expo-sqlite WASM) needs COEP/COOP headers and has no FTS (Verified above), which may conflict with embedded third-party content.
- The Livewire/Blade portal and the Expo web export are two different web surfaces today (file 14); the offline strategy applies only to whichever surface is the learner web app; decide in the front-end decision.

## 10. Reconnect and realtime
Reverb is the existing chat transport; Echo/pusher-js reconnect behaviour was not tested. On resume: re-subscribe, fetch missed messages by last-seen id with the REST endpoint (`conversations/{c}/messages`). Reverb scaling facts are in file 14.

## 11. Recommendation (for owner approval; not a decision)
1. **Phase-1 slice**: no offline packs. Cache the Quran text in expo-sqlite (or ship it as a bundled, hash-checked asset) so the reader works offline; the `offline_packs` flag stays off until audio/translation licences exist. Persist last-read and progress events in a local outbox. Start using NetInfo only to trigger sync.
2. **Local store**: expo-sqlite for content and outbox (official, Expo Go compatible, supports encryption in a dev build); MMKV optional later for small settings. Revisit WatermelonDB only if reactive large lists become a bottleneck.
3. **Sync**: pack manifest (version, hash, licence expiry) plus an idempotent outbox API (client UUID); server-derived XP; last-write-wins only for preferences and last-read.
4. **Downloads**: `DownloadTask` with persisted `savable()` state, SHA-256 verification, Wi-Fi-only option, per-surah audio packs after written licence.
5. **Licence gate**: no persistent offline audio, translation or tafsir pack for a source until its licence permits caching or redistribution in writing; QF content only through Content Sync.
6. **Web**: PWA shell and text offline only; audio online.
7. **Child privacy**: per-user local data, wipe on sign-out/consent withdrawal, no third-party SDK on learner events; SQLCipher decision at the DPIA.
8. **Measure before promising**: measure the Tanzil file; set a pack-size budget; test on a real low-end Android device and an iOS Safari PWA after 7 days.

## 12. Unverified or open items
Tanzil text file size; reciter list, bitrates and durations; audio licence terms (EveryAyah, QF audio); typical free storage on target devices; share of 2G/3G users; quiz and phrase replay safety on the server; whether our hosting supports HTTP range; TanStack Query persistence plugins; WatermelonDB Expo setup; iOS/Android backup behaviour; app-store policy for downloadable content in child-directed apps; audio range requests in service workers.

## Change log
- 2026-12-09: Created file 23 (P0-17).
