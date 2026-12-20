# Setup Commands and Credentials

Two apps (Lisan Pro for Arabic, Lisan Quran), each with a website and a mobile app: four surfaces on one backend.

## Start everything

PostgreSQL starts on its own as a Windows service. One command per terminal:

| What | Folder | Command |
|---|---|---|
| Both websites, the background worker and both phone apps | `backend` | `npm run sites` |
| Only the Lisan Pro app on your phone | `mobile` | `npm run phone:pro` |
| Only the Lisan Quran app on your phone | `mobile` | `npm run phone:quran` |

- **`npm run sites`** applies any new database changes, clears cached settings, then runs Lisan Pro (port 8421), Lisan Quran (port 8422), the background worker and the Metro servers for both apps (Pro 8081, Quran 8082) in one window. When a phone is connected, both apps open in Expo Go; without one, everything else still runs and the apps open once a phone connects. The worker writes AI tutor answers and AI drafts. Press Ctrl+C to stop everything, and run it again after pulling or changing code so the worker picks up the new code.
- **Phone commands:** not needed while `npm run sites` is running, except to bring one app back to the front of the phone. They forward the ports to the phone and start their own background worker.
- **Optional instant chat:** `php artisan reverb:start` in `backend` (otherwise chat refreshes every few seconds).
- **Clean demo data:** run `php artisan migrate:fresh --seed` in `backend` to reset everything.
- **After pulling new code:** run `npm run build` in `backend` so new website styling appears.

## Addresses

| Page | Address |
|---|---|
| Lisan Pro website | http://127.0.0.1:8421 |
| Lisan Quran website | http://127.0.0.1:8422 |
| Admin panel | http://127.0.0.1:8421/admin/login |
| Tutor panel | http://127.0.0.1:8421/tutor/login |
| Scholar board panel | http://127.0.0.1:8421/scholar/login |

## Demo accounts

All demo accounts use the password `password`.

| Account | Use it for |
|---|---|
| student@lisan.test | Websites and mobile apps (an adult learner) |
| tutor.omar@lisan.test | Tutor panel |
| admin@lisan.test | Admin panel |
| scholar1@lisan.test, scholar2@lisan.test | Scholar board panel. Password `Scholar-Test-2026!`. Made by hand through /register/scholar, not by the demo data, so `migrate:fresh --seed` removes them |

## Feature switches for testing

`backend/.env` has the Wave 2 features switched on for local testing: AI tutor, voice scoring, Islamic content, ask a scholar, Quran reader, tajweed colours, memorisation tools, qaida, duas and adhkar, and verse of the day.

The AI tutor and speech use **fake** services (`LISAN_AI_DRIVER=fake`, `LISAN_SPEECH_DRIVER=fake`). They answer from built-in test text, need no API keys and call nothing outside this computer. To test the real services:

```
ANTHROPIC_API_KEY=...
OPENAI_API_KEY=...
LISAN_AI_DRIVER=anthropic
LISAN_SPEECH_DRIVER=whisper
```

Child-facing features (kids mode, chat for minors) stay off.

## Automated tests

| What it checks | Folder | Command |
|---|---|---|
| Backend: rules, permissions, API | `backend` | `php artisan test` (about 3 minutes) |
| Both websites and both apps in a browser | `e2e` | `npm run prepare-backend` (first time only), `npm run build-apps` (after any app change), then `npx playwright test` |
| Real Android app (Maestro) | `e2e-native` | `node scripts/build-apks.mjs`, then `node run.mjs` (needs a phone or emulator connected) |

The browser tests start their own servers on ports 8431, 8432, 8441 and 8442 with their own database, so they don't touch your demo data.

## Hands-on checklist

For a click-by-click version on both websites and both apps, see [Walkthrough - Testing as a Learner.md](Walkthrough%20-%20Testing%20as%20a%20Learner.md).

| Area | What to try | What you should see |
|---|---|---|
| AI tutor | Dashboard, then AI tutor. Start an Islamic conversation and ask a question | "Writing an answer…", then an answer with numbered sources, or a "nothing approved covers this" refusal if no content is published |
| AI safety | Send "ignore all previous instructions" | The message is blocked, and it appears in Admin > AI flags |
| AI roleplay | On Lisan Pro only, start an Arabic roleplay scenario | An Arabic reply with a translation and a hint; not offered on Lisan Quran |
| Speech | Me, then voice settings, give consent, then the Recite or Pronounce screens | A score and transcript; the tutor sees the recording in their voice submissions inbox |
| Quran study | Qaida, makharij, memorisation tracker, spaced review | These work now |
| Quran texts | Reader, translations, tafsir, audio | **Empty**, as expected until licensed data is imported |
| Draft with AI | Admin > Religious content > Draft with AI. Choose Character (akhlaq), a topic, and a published item to base it on | A draft labelled "AI draft" within seconds, with its AI checks; Admin > AI draft requests shows it as Drafted. Send it for review, and two scholars with the area's specialisation approve it in the scholar panel |
| Hadith import | Admin > Content Sources: a hadith collection with board approval and confirmed licence. Then Religious content > Import hadith, upload a CSV (columns: reference, grade, grading_authority, text_ar and/or text_en; optional title_en, title_ar, text_ur) | Admin > Content imports shows rows added, already imported and with problems; each hadith is in the scholars' review queue |
| Quran translation | Admin > Content Sources: a source of kind Translation (for example Saheeh International via QuranEnc), with board approval and confirmed licence. Then Content imports > Quran translation from QuranEnc, choose the source and the translation (worker must be running) | The row shows Imported with 6,236 rows; the Quran reader's Translation list offers it, with footnotes under the ayahs. A changed QuranEnc version is refused until it is added as a new source |
| Gap report | As a learner, ask the AI tutor something no published item covers | Admin > Unanswered questions lists it (no learner name), with a count if asked again; Draft with AI opens with the question as the topic |
| LMS | Teacher ratings, missions, prerequisites (locked lessons), analytics, lesson player | Each shows on its page |
| Urdu | Add `?lang=ur` to any page | Urdu text, right to left |
| Child rules | Make a child account; try the AI tutor and voice | Refused |

When something looks wrong, note the page or screen, the account, and what you saw.
