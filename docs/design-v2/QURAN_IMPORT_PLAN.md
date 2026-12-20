# Quran text: import plan and attribution placement

Status: **for your review. Nothing has been imported and no verse has been changed.** Decision 6 asks to see this first.

## 1. Source and licence (read from tanzil.net on 3 Dec 2026)

- **Source:** Tanzil Project, Quran text, **Uthmani**, version 1.1 (published February 2021). Download page: https://tanzil.net/download/
- **Licence page** (https://tanzil.net/docs/Text_License) says "License: Creative Commons Attribution 3.0". The download page calls the same text "Terms of Use" and never names the licence. Both are quoted below.
- **Conditions (verbatim from the page):**
  - "Permission is granted to copy and distribute verbatim copies of this text, but CHANGING IT IS NOT ALLOWED."
  - "This Quran text can be used in any website or application, provided that its source (Tanzil Project) is clearly indicated, and a link is made to tanzil.net to enable users to keep track of changes."
  - "This copyright notice shall be included in all verbatim copies of the text, and shall be reproduced appropriately in all files derived from or containing substantial portion of this text."
  - Header in the file: "Tanzil Quran Text / Copyright (C) 2007-2021 Tanzil Project".
- **Not stated on the pages:** commercial use (the grant is "any website or application", so I read it as allowed), the exact attribution sentence, and the line format of the `.txt` download. I will check the line format on the real file before writing any importer.
- **Translations are a different licence** ("non-commercial purposes only" unless you get permission from the translator). Nothing in this plan uses a Tanzil translation. Quran translations and tafsir stay out until you pick sources.

## 2. What I need you to choose on the download page

| Option | My recommendation |
|---|---|
| Quran text type | **Uthmani** (not "Uthmani (Minimal)") |
| Output format | **Text** (one line per ayah) |
| Include pause marks | Off |
| Include sajdah signs (۩) | Off |
| Include rub-el-hizb signs (۞) | Off |
| Tatweel below superscript alefs | Off |
| Sequential tanweens | Off (only for the me_quran font) |

I recommend all marks off because the reader splits ayat into words, and extra signs make that harder. These are Tanzil's own variants, so choosing them does not change the text. **You download the file** (the licence needs you to accept the terms), or tell me to fetch it with the same settings.

## 3. How the text is stored and protected

1. File committed **untouched** at `backend/database/data/quran/quran-uthmani.txt`, header and copyright notice intact, plus `quran-uthmani.txt.sha256` and a short `README.md` (source URL, version, date downloaded, options chosen).
2. A `quran_ayat` table: `surah` (smallint), `ayah` (smallint), `text`, unique on (`surah`, `ayah`). **Needs your approval before I write the migration**; local only.
3. `php artisan quran:import`: checks the SHA-256 against the checksum file, parses, and inserts in one transaction. Re-running is safe. It refuses to run if the hash, the 114 surahs or the ayah total do not match what the file contains.
4. The text is never edited, normalised or re-encoded on import. Search, if we add it, uses a separate derived column that is clearly marked as derived.
5. Tests use a **synthetic fixture** (placeholder strings such as `test ayah 1`, not Quran text) for the importer logic, and one test that checks the real file's hash and counts.
6. No one types Quran text anywhere in code, tests, seeders or translation files.

Surah names and the basmala: Tanzil's text file does not give surah names. I will not type them from memory either. I need a verified metadata source (Tanzil publishes metadata separately; I will check its licence) before the reader shows names. How the basmala is represented in the file will be checked on the real download and rendered from data.

## 4. Replacing the three hardcoded verses

| Where | Today | Plan |
|---|---|---|
| `home.blade.php` (hero preview) | A verse typed in the view, with three word glosses | Read **12:2** from `quran_ayat`. Split into words by whitespace from the data. The three English glosses are not Quran text, but they are translations, so they need a reviewed source (see below) |
| `tracks/show.blade.php` (Quran track hero) | A verse typed in the view | Read **43:3** |
| `learn/lesson.blade.php` (Quran lesson) | The basmala typed in the view, with four word glosses | Read **1:1** (or the basmala as the data represents it) |

The surah and ayah numbers I use are references, not Quran text. Please confirm them when you review.

**Word-by-word glosses** ("In the name", "of Allah" ...) are translations. Tanzil's text has no word meanings. Options: (a) author them as lesson content with a named reviewer (backend gap G1, which you approved as a proposal), or (b) show the verse without glosses until a source is chosen. I recommend (b) for the home and track heroes and (a) for the lesson.

## 5. Attribution placement

Every place that shows Quran text shows the source, and the data itself carries it so a client cannot forget.

- **API:** every response that returns ayat includes `source: { name: "Tanzil Project", url: "https://tanzil.net", version: "1.1", license: "CC BY 3.0" }`.
- **Web, inline:** a small caption directly under any verse: "Quran text: Tanzil Project" with "Tanzil Project" linking to https://tanzil.net. Same caption on the home hero, the track page hero and the Quran lesson.
- **Web, global:** the site footer gets one line on every page: "Quran text from the Tanzil Project (tanzil.net), CC BY 3.0, unmodified." with the link.
- **Mobile, inline:** the same caption under the verse card, tappable (opens tanzil.net in the in-app browser).
- **Mobile, About:** Profile gets an "About and licences" row that shows the full copyright notice text from the file header.
- **Repository:** the notice stays in the data file's header and in the README beside it.
- Attribution captions are never covered by points pop-ups, confetti or promotions (section 8 of the brief).

## 6. Not included

- **Tajweed colours:** stay off. The colour key stays hidden until you pick a tajweed source.
- Reciter audio, translations, tafsir, the hifz tracker and the reader screen (mobile 09). All wait for sources and decisions.

## 7. Steps, each stopping for you

1. You confirm the download options and the ayah references, and approve the `quran_ayat` migration and a read endpoint (`GET /api/v1/quran/ayat?surah=&from=&to=`).
2. I show the migration and the importer before writing them. Local migration only.
3. I import and report counts and the hash.
4. I replace the three verses and add the attribution, then show you screenshots (web light and dark, mobile).
