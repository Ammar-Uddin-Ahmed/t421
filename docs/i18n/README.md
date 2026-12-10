# Arabic text review

All Arabic text in the Lisan apps (Lisan Pro and Lisan Quran, websites and mobile apps, plus the admin and tutor panels) was written by Claude and has not been checked by a native speaker. `arabic-review.csv` holds every string in one place (1,630 on 2026-12-10).

**For the reviewer.** Open the CSV in Excel or Google Sheets (UTF-8). For each row read `english` and `arabic`. Fill `review_status` with `ok`, `change` or `question`; for `change`, write the corrected Arabic in `corrected_arabic`; use `reviewer_note` for anything else. Rows with `new_since_baseline = yes` were added in Wave 1 or Wave 2 (since 5d3a22e) and are the priority. Keep `:placeholders` (for example `:site`, `:minutes`) and `{{placeholders}}` exactly as they are.

**For developers.** Regenerate after adding strings: `node docs/i18n/export_arabic_review.cjs <baseline-commit>` from the repo root. Apply corrections back to `backend/lang/ar.json`, `backend/app/Filament/lang/ar.json`, `backend/lang/ar/*.php` or `mobile/src/i18n/ar.ts` (the `file` column says which).

Religious text is not in these files: Quran text comes only from the Tanzil data, and no hadith text exists in the apps.
