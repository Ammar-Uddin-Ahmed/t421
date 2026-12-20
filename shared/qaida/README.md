# Qaida lessons and audio

The Quran website and the mobile app both read their Qaida lessons from this folder.

| Path | What it is | In git? |
| --- | --- | --- |
| `lessons.json` | The lessons in teaching order, and which stages are switched on | yes |
| `audio/` | Real recordings only. Each is an mp3 of 1 to 2 seconds at normalised volume | yes |
| `audio-review.json` | Scholar approval for each audio file, keyed by file name | yes |
| `audio-placeholders/` | Silent placeholders for local development and CI | no (git-ignored) |
| `CHECKLIST.md` | Every file the lessons need, with its status. It is generated, so don't edit it by hand | yes |
| `engine/` | The lesson logic both apps share | yes |

The apps play `audio/<name>` when that file exists. Otherwise they play `audio-placeholders/<name>`. Dropping in a recording needs no code change.

Run these commands from `shared/`:

| Command | What it does |
| --- | --- |
| `npm run placeholders` | Writes a placeholder for each file that has no recording yet. It removes placeholders once their recording exists, and adds any missing entries to audio-review.json. Run it after cloning and in CI. |
| `npm run validate` | Fails if the data is broken, or a file has neither a recording nor a placeholder. |
| `npm run validate:release` | Fails unless every file used by an **enabled** stage is a real recording in `audio/` and is approved in `audio-review.json`. Run it before every release build. |
| `npm run checklist` | Rebuilds CHECKLIST.md. |
| `npm test` | Runs the engine unit tests. |

## Stages

Each stage in `lessons.json` has `"enabled": true` or `false`. The player and the engine skip disabled stages, and the release check ignores their audio. At first only `letters` and `harakat` are on. Switch a stage on once all its audio is recorded and approved.

## Adding or replacing a recording

1. Record the sound. Use mp3, mono, 44.1 kHz, about 1 to 2 seconds, with the silence trimmed and the volume normalised to roughly -16 LUFS. Any file size is accepted.
2. Save it in `audio/` with the exact name shown in CHECKLIST.md, for example `sad_fatha.mp3`.
3. After a scholar approves the recording, update its entry in `audio-review.json`:
   ```json
   "sad_fatha.mp3": { "file": "sad_fatha.mp3", "reviewed": true, "reviewedBy": "Name of scholar", "reviewedAt": "2026-12-20" }
   ```
   A file used by several lessons has a single entry.
4. Run `npm run placeholders`, `npm run validate` and `npm run checklist`.
5. If you replace an approved recording, set `reviewed` back to `false` until a scholar hears the new one.

Do the priority letters first: ص ض ط ظ ق ع ح. They are listed at the top of the checklist.

## Needs scholar confirmation

Confirm these before recording. They are listed in `pendingConfirmation` in lessons.json and in the checklist:

- **The word list** for the words stage: أَحَدٌ صَمَدٌ قَمَرٌ قَلَمٌ بَابٌ نُورٌ نَارٌ كِتَابٌ وَلَدٌ شَمْسٌ رَبِّ فَلَقٌ
- **Madd on alif written as آ** (`alif_madd_alif.mp3`)

## Scholar review

Bundled audio follows the same rule as the recordings in the scholar panel: a child must not hear a sound that a scholar has not approved. `audio-review.json` records that approval for each bundled file. `validate:release` blocks the release until every enabled file is real and approved.

When a device is online and the server has a scholar-approved recording for an item, the app plays that recording instead and caches it on the device.

**For now, approved server recordings replace only the letter-name clips (`{letter}.mp3`).** The server keeps one clip per item of the old Qaida. Only its `letters.NN` items hold a single sound that matches one player file. Its harakat, tanween, sukoon, shaddah and madd items each hold several sounds in one clip. So for those, and for every later stage, the player always uses its own bundled, scholar-reviewed files.

## How placeholders are detected

A file counts as a placeholder only if it contains the text `LISAN_PLACEHOLDER` in its ID3 tag, or if its bytes exactly match the generated placeholder (by SHA-256 checksum). File size is never used. A placeholder copied into `audio/` by mistake is reported as an error.

## File names

| Sound | Name |
| --- | --- |
| Letter name | `{letter}.mp3` |
| Fatha, kasra, damma | `{letter}_fatha.mp3`, `_kasra`, `_damma` |
| Tanween | `{letter}_fathatan.mp3`, `_kasratan`, `_dammatan` |
| Madd (ا ي و) | `{letter}_madd_alif.mp3`, `_madd_ya`, `_madd_waw` |
| Sukoon (أَبْ إِبْ أُبْ) | `{letter}_sukoon_fatha.mp3`, `_kasra`, `_damma` |
| Shaddah | `{letter}_shaddah_fatha.mp3`, `_kasra`, `_damma` |
| Word | `word_{id}.mp3` |

The letter ids follow the order in `backend/app/Support/ArabicAlphabet.php`: alif ba ta tha jeem haa(ح) kha dal dhal ra zay seen sheen sad dad tah zah ain ghain fa qaf kaf lam meem noon ha(ه) waw ya.

## Switching the new player on

The new player is off until real recordings ship:

- **Website:** `LISAN_QAIDA_PLAYER_V2=true` in `backend/.env`. While it's off, `/kids/qaida` shows the existing player and `kids/qaida/sync` returns 404. It is an environment setting, not an admin flag, so the deploy check can see it.
- **Mobile:** `EXPO_PUBLIC_QAIDA_PLAYER_V2=1` at build time. The server's `player_v2` must also be on. The app remembers the server's last answer for offline launches.

`npm run check:deploy` (it also runs before every backend `npm run build`, and in CI) fails when:

- `shared/qaida/lessons.json` is missing (there's no fallback path), or
- either flag is on and `npm run validate:release` fails for the enabled stages.

In CI, set the repository variables `LISAN_QAIDA_PLAYER_V2` and `EXPO_PUBLIC_QAIDA_PLAYER_V2` to the values the deploy uses.

## Website build

The website imports the engine and lessons through Vite (`@qaida` alias in `backend/vite.config.js`). The audio comes from `virtual:qaida-audio` (`build/vite-audio-plugin.mjs`):

- **Dev server (`npm run dev`):** real recordings plus placeholders.
- **`npm run build`:** real recordings only. A placeholder can't ship.
- **`QAIDA_PLACEHOLDERS=1 npm run build`:** includes placeholders, for a local build without a dev server.

The backend reads `lessons.json` only from `../shared/qaida/lessons.json`, so deploy the `shared/` folder next to `backend/`. The website has no service worker. Play continues offline while the page stays open, but a reload needs a connection.

## Website manual checks

Run these on `/kids/qaida` with `LISAN_QAIDA_PLAYER_V2=true`, signed in as a child account.

- [ ] **First tap, Chrome:** a fresh load makes no sound. Tapping the big letter plays it. "Next" and the vowel tiles then play without delay.
- [ ] **First tap, Safari (macOS and iPhone):** the same, including the quiz sound, which plays on its own right after the last vowel tile.
- [ ] **Slow repeat:** the slow button plays the same clip slower, at the same pitch. The normal button plays it at normal speed.
- [ ] **One sound at a time:** tapping tiles quickly never plays two clips at once.
- [ ] **Wrong answer:** the tile wobbles gently in gold and the sound plays again. The child can keep trying and there is no failure screen. A first-try answer gives 3 stars.
- [ ] **Resume:** reload in the middle of the vowel tiles. The same letter opens with the same tiles ticked.
- [ ] **Offline play:** with the page open, switch DevTools to Offline and finish two letters. Stars and progress keep counting. Reloading while offline won't work, because there's no service worker, by design.
- [ ] **Reconnect sync:** go back online. One request goes to `POST /kids/qaida/sync`, carrying the furthest lesson and the queued answers. Reload: the place is kept and the parent's Qaida progress shows the answers.
- [ ] **Never backward:** with the server further on (for example a child on old tanween), the page shows "More lessons are coming soon". "Play again" replays the letters for stars, and sync never sends a lesson behind the server's.
- [ ] **Parental gate:** a short tap on the lock does nothing. Pressing and holding for 2 seconds fills the ring and asks a sum. A wrong answer says "Not quite" and the right one opens the panel. Escape closes it.
- [ ] **Grown-ups' panel:** the lessons and stars are right. The sound switch mutes the player at once and stays off after a reload. "Start again" asks to confirm ("This restarts the child's lessons from the first letter, on this device only. Their stars are kept."), then starts from alif with stars kept. Finishing the replayed lessons returns the child to their furthest lesson.
- [ ] **Look:** light mode only, with the green rounded header, gold action buttons and raised tiles. The Arabic is in the Quran font (Amiri), large. Check in Arabic and Urdu (right-to-left) as well as English.

## Mobile build

- **How mobile reads `shared/`:** Metro watches `../shared` (`mobile/metro.config.js`, `watchFolders` plus `nodeModulesPaths`). The engine and lessons are imported as `@qaida/...` (`mobile/tsconfig.json`). No files are copied.
- **The audio map:** `mobile/src/qaida/audioMap.ts` (file name to `require(...)`) is generated by `mobile/scripts/qaida-audio.cjs`. It is not committed. Metro regenerates it every time it starts, or run `node scripts/qaida-audio.cjs` from `mobile/` by hand.
  - **`EXPO_PUBLIC_QAIDA_PLAYER_V2` off:** an empty map, so no Qaida audio ships.
  - **On, release build** (`EAS_BUILD_PROFILE=production`, `QAIDA_RELEASE=1`, or `NODE_ENV=production` as in `expo export`): runs `validate:release` first and stops the build if it fails. The map then holds real recordings from `audio/` only.
  - **On, dev build** (`expo start`, or `QAIDA_DEV_AUDIO=1` for a local export): real recordings, with `audio-placeholders/` as the fallback. Run `npm run placeholders` in `shared/` first.
- **The player** shows only when the app was built with `EXPO_PUBLIC_QAIDA_PLAYER_V2=1` **and** the server's `player_v2` is on. The app remembers the server's last answer, so an offline launch opens the same player. Otherwise the existing player stays.
- **Audio:**
  - Plays with the iPhone silent switch on (`playsInSilentMode`). Never plays in the background, and stops when the app leaves the foreground.
  - Asks other apps to pause while it plays (`doNotMix`).
  - A call or another interruption ends the current clip cleanly.
  - Approved server recordings (letter names only, see above) are downloaded once into the app's documents and used offline after that.
- **Sync:** answers are queued while offline. The position, queued answers and stars go to `kids/qaida/sync` when the app comes to the foreground, when the connection returns, and after every step.

## Mobile manual checks

Run these on a development build (`EXPO_PUBLIC_QAIDA_PLAYER_V2=1`, server `LISAN_QAIDA_PLAYER_V2=true`), signed in as a child account, on a real iPhone and a real Android phone.

- [ ] **First launch:** with no saved progress, the player opens straight on the child's current lesson, the same letter the website shows. Tapping the big letter plays it. There is no tab bar and no other screen.
- [ ] **Airplane mode play:** switch airplane mode on, then close and reopen the app. It opens the same player at the same place. Finish two letters: every sound plays and stars count.
- [ ] **Reconnect sync:** switch airplane mode off. Within a few seconds one `POST kids/qaida/sync` carries the furthest lesson and the queued answers. The website then shows the same place, and the parent's progress shows the answers. Bring the app back from the background: it syncs again.
- [ ] **Silent switch on iPhone:** with the ring/silent switch on silent, every clip still plays.
- [ ] **Backgrounding mid-clip:** tap a letter and go to the home screen at once. The sound stops straight away and nothing plays in the background. Come back: the same step is on screen and tapping plays again.
- [ ] **Phone call interruption:** start a clip and receive a call (or a FaceTime or WhatsApp call). The clip stops. After the call the player still responds and the next tap plays normally. Other apps' music pauses while a clip plays.
- [ ] **Slow repeat and one sound at a time:** the slow button plays the clip slower at the same pitch. Fast taps never overlap two clips.
- [ ] **Wrong answer:** a gold wobble border and the sound again, with no failure screen. First try gives 3 stars.
- [ ] **Coming soon:** a child whose server place is beyond the enabled stages sees "More lessons are coming soon" and "Play again", never "done". Replaying never moves the server's place back.
- [ ] **Parental gate:** a short tap on the lock does nothing. Holding it for 2 seconds brightens it and asks a sum. A wrong sum says "Not quite" and the right one opens the panel. The Android back button closes it.
- [ ] **Reset:** "Start again from the first letter" asks to confirm with the text "This restarts the child's lessons from the first letter, on this device only. Their stars are kept." Confirming starts from alif with stars kept. Finishing the replayed lessons returns to the furthest lesson. The sound switch mutes at once and stays off after restarting the app.
- [ ] **Look and languages:** light mode only, with the green rounded header, gold buttons, raised tiles and large Amiri glyphs. Switch to Arabic and to Urdu: the interface is right to left and every player text is translated. The Arabic tiles read right to left in every language.
- [ ] **Flag off:** a build without `EXPO_PUBLIC_QAIDA_PLAYER_V2`, or a server with `player_v2` off, shows the existing player unchanged.

## Child-only routing (step 5)

A third switch, off by default and separate from the player switches:

- Website: `LISAN_QAIDA_CHILD_ONLY=true`. It works only while `LISAN_QAIDA_PLAYER_V2` is on too, together with `kids_mode` and the Qaida.
- Mobile: build with `EXPO_PUBLIC_QAIDA_CHILD_ONLY=1` together with `EXPO_PUBLIC_QAIDA_PLAYER_V2=1`. The server's `child_only` must also be on. The app remembers the server's answer, so an offline cold start behaves the same way.
- `npm run check:deploy` fails when child-only is on while its player switch is off, or when `validate:release` fails.

When it is on, a child account sees only the Lesson Player. The way out is the corner gate (hold, then the sum). Behind it are: switch child, back to the parent area, log out, progress, start again and sound. Switch child and parent area still ask for the parent's password. To roll back, turn the switch off; routing then works exactly as before.

### Manual check list: website (switch on)

- [ ] Cold start: open the site as a child, or hand over from the parent area. You land on `/kids/qaida`, with no footer and no "For grown-ups" link in the header.
- [ ] Typing `/kids`, `/dashboard` or `/kids/read` sends you back to the player.
- [ ] Tap the logo: the player stays.
- [ ] Press the browser back button: the page stays.
- [ ] The gate shows: switch child, back to the parent area, log out.
- [ ] Switch child asks for the parent password. The list then shows the child you just left first, marked "Last active". Pick another child: that child's own progress shows, and nothing from the first child.
- [ ] Back to the parent area, after the password, opens the parent area.
- [ ] Log out signs out and opens the login page.
- [ ] Switch off: `/kids`, the footer, the "For grown-ups" link and the browser back button work exactly as before.

### Manual check list: mobile (both builds, switch on)

- [ ] Cold start, online and in airplane mode: opens straight on the player, with no tabs.
- [ ] Android hardware back on the player: nothing happens.
- [ ] iOS swipe from the edge: nothing happens.
- [ ] A link to another screen (for example a notification) is sent back to the player.
- [ ] The gate shows: switch child, back to the parent area, log out, progress, start again (same confirm text) and sound.
- [ ] Switch child asks for the parent password, then shows the picker with the last child picked at the top. Picking a child opens that child's player with that child's own progress.
- [ ] Back to the parent area, after the password, opens the parent home.
- [ ] Log out opens the sign-in screen.
- [ ] Server switch off, or a build without the switch: the kids home, tabs and back buttons behave as before.

## Offline clip generator

The clips are made on your computer with [Piper](https://github.com/OHF-Voice/piper1-gpl) and ffmpeg. There is no API and no cloud TTS, and no person records them.

**Two voices.** Each clip is made by one of two local voices:

- **SILMA TTS** (`silma-ai/silma-tts`, **Apache-2.0**; vocoder `charactr/vocos-mel-24khz`, MIT) makes the **letter names** (`alif.mp3`, `ba.mp3` … say أَلِف, بَاء). It sounds like a real person. It has no fixed timing knob; the same text and `seed` (`_defaults.seed`, 1234) always give the same audio. Said alone, a vowelled syllable comes out as a vague "aah", so each **vowelled syllable** (`ba_fatha.mp3` …) is said at the start of a short word with a stop after it (بَ → `بَتَبَ.`, set by `_defaults.silmaCarrier`), and `silma_gen.py` cuts it out at the stop's silent closure. The cut syllable is short (about 0.1–0.2 s), so silence pads it to the 0.8 s minimum.
- **Piper** (below) is kept as a per-clip fallback (`"engine": "piper"`).

A clip's voice can be switched with `"engine": "silma"` or `"engine": "piper"` on its entry in `tts-overrides.json` (or for all clips in `_defaults`). For SILMA, `"silmaText"` sets what it reads; by default it reads the Arabic with a full stop after it.

SILMA setup (once, Windows, CPU, about 3 GB with the model): create `.venv-silma` in `tools/generate-audio`, install CPU `torch`/`torchaudio`, then `pip install --no-deps silma-tts` and its runtime packages (`numpy<=1.26.4`, `soundfile`, `vocos`, `omegaconf`, `hydra-core`, `x_transformers`, `torchdiffeq`, `ema_pytorch`, `pydub`, `librosa`, `matplotlib`, `huggingface_hub`), and download the two models into the Hugging Face cache. `silma_gen.py` stubs the text normaliser (its `pynini` dependency does not build on Windows). It takes about 2 minutes a clip; `npm run audio:generate -- --letters` makes all 28 names in about an hour.

**Piper voice and licence.** The voice is `ar_JO-clartts-medium`. It is trained on the ClArTTS dataset (MBZUAI), licensed **CC BY 4.0**. Commercial use is allowed **with attribution**, so keep this credit in the apps' credits or about screen: *"Qaida voices: SILMA TTS (SILMA AI), Apache 2.0; ClArTTS (MBZUAI), CC BY 4.0, via Piper."* Every generated mp3 also carries that credit in its comment tag. The `kareem` voices were rejected because their dataset has no licence.

**Setup, once (from `shared/qaida/tools/generate-audio`):**

```
python -m venv .venv
.venv/Scripts/python -m pip install piper-tts
mkdir voices
curl -L -o voices/ar_JO-clartts-medium.onnx      https://huggingface.co/rhasspy/piper-voices/resolve/main/ar/ar_JO/clartts/medium/ar_JO-clartts-medium.onnx
curl -L -o voices/ar_JO-clartts-medium.onnx.json https://huggingface.co/rhasspy/piper-voices/resolve/main/ar/ar_JO/clartts/medium/ar_JO-clartts-medium.onnx.json
```

`.venv/` and `voices/` are git-ignored. ffmpeg must be on PATH.

**Run (from `shared/`):**

| Command | What it does |
|---|---|
| `npm run audio:quick` | Quality test: 6 clips only (ba, ta, sad, dad, qaf and ain, each with fatha) |
| `npm run audio:generate` | Every clip of the **enabled** stages (letters and harakat today: 112 files) |
| `npm run audio:generate -- --only ta_fatha.mp3,ta.mp3` | One clip or a short list |
| `... --force` | Also regenerates clips that are already approved |
| `... --dry` | Shows the text each clip would use, without making anything |

Each clip is processed in this order:

- It is cut to the speech, with a short fade in and fade out.
- It is brought to the same loudness as every other clip (−16 LUFS).
- About **150 ms of silence** is added before and after.
- It is saved as 128 kbps mono mp3 in `qaida/audio/`, where it is committed.

Finished clips are **0.8 to 2.5 s** long. Speech is never cut: if a clip's speech is longer than 2.2 s, the run stops and names the clip, so you can give it a faster `lengthScale`. A clip that would be shorter than 0.8 s is spoken again more slowly (up to rate 2.2), then padded with silence if it is still short. Audio is never looped or stretched. The log prints each clip's rate, speech length and clip length.

**Speaking rate** is Piper's length scale; bigger means slower. The global default is `"_defaults": { "lengthScale": 1.15 }` in `tts-overrides.json`. Pass `--length-scale 1.3` to change it for one run. A file's own `lengthScale` wins over both.

**Same result every time.** Piper's two noise settings (`noiseScale` and `noiseWScale`) are 0 by default in `_defaults`, so the same text and rate always give byte-identical audio. Changing either one, globally or for a single file, makes that clip vary between runs.

`--keep-review` regenerates without touching `audio-review.json`, for listening tests only. It is refused for an approved clip. Generated clips are real files: the placeholder check (marker or checksum) leaves them alone.

**Review rules.**
- The generator **never approves**. Every clip it makes or remakes gets `reviewed: false`, and any earlier approval or rejection of that clip is cleared.
- An approved clip is skipped unless you pass `--force`.

**What the voice is given.**

- **Letter clips** (`ba.mp3`): the letter's name in Arabic, for example `بَاء`.
- **Vowelled clips** (`ba_fatha.mp3`): the exact syllable as Piper phonemes, for example `[[ bˈa ]]` or `[[ s̪ˈa ]]`, from the sound table in `tools/generate-audio/spoken.cjs`. Given a lone vowelled letter as Arabic text, the voice reads the letter's *name* (صَ becomes "ṣaad"), so plain Arabic text can't be used here.
- **Heavy letters:** the table uses the voice's own training notation: ص `s̪`, ط `t̪`, ض `dˤ`, خ `χ`, ق `q`. ظ is given as `ðˤ`; check it by ear.
- **Overrides:** a text in `tts-overrides.json` may be either Arabic or `[[ phonemes ]]`.

**Fixing a clip that sounds wrong.** You don't need to change any code:
1. Add an entry to `qaida/tools/generate-audio/tts-overrides.json`:
   ```json
   {
     "ta_fatha.mp3": { "text": "أَ تَ", "lengthScale": 1.4 },
     "qaf.mp3": "قَافْ"
   }
   ```
   - `text` is what Piper reads, for example with a carrier such as `أَ` before a short sound.
   - `lengthScale` slows the speech down (the default is 1.15).
   - `noiseScale` and `noiseWScale` are optional; leave them out to keep the clip repeatable.
   - A plain string sets only the text.

   A carrier word is spoken inside the clip, so listen again after regenerating.
2. Run `npm run audio:generate -- --only ta_fatha.mp3`.
3. Review it again.

**Review tool (local, for development only, never part of an app build):** run `npm run audio:review` and open http://127.0.0.1:5199.
- Enter your name once.
- Heavy letters come first, then the light letters most often confused with them, then the rest.
- **Approve** writes `reviewed: true`, `reviewedBy` and `reviewedAt` into `audio-review.json`. Only real clips in `audio/` can be approved.
- **Reject** sets `status: "needs-regeneration"` with your note. The bottom of the page lists rejected clips as a ready-made `tts-overrides.json` snippet, together with the `--only` command to regenerate them.

**Reminder:** `npm run validate:release` and the deploy check keep failing until **every** clip of the enabled stages is real **and** approved. Until then, both player switches must stay off in production.
