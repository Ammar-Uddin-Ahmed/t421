# Pending migrations (do not run without approval)

Migrations here are prepared but not part of `database/migrations`, so `php artisan migrate` ignores them. `CheckAgeBandsCommandTest` fails if the drop below appears in the migrate path.

## 2026_12_09_200000_drop_date_of_birth_from_student_profiles.php

Approved by the owner on 9 Dec 2026, to run later, **one environment at a time, each time with the owner's written go-ahead for that environment** (ground rule 2). Nothing in this runbook has been run anywhere.

The drop cannot be undone by the migration: `down()` brings back an empty column. **The only rollback is the backup taken in step 2.**

### Runbook (PostgreSQL; replace `<db>`, `<host>`, `<user>`)

| Step | Command or action | Pass when |
|---|---|---|
| 0 | Owner's written go-ahead for this environment; note its reference | reference recorded below |
| 1 | `php artisan lisan:check-age-bands` | exit code 0 (every row with a date of birth has an age band) |
| 2a | Full backup: `pg_dump -h <host> -U <user> -Fc -f lisan-<env>-before-dob-drop.dump <db>` | file exists, non-empty |
| 2b | Table-only backup (used for the rollback): `pg_dump -h <host> -U <user> -Fc -t student_profiles -f student_profiles-before-dob-drop.dump <db>` | file exists |
| 2c | Restore test into a scratch database: `createdb -h <host> -U <user> lisan_restore_check` then `pg_restore -h <host> -U <user> -d lisan_restore_check lisan-<env>-before-dob-drop.dump`, then compare `SELECT COUNT(*) FROM student_profiles;` in both | counts equal; drop the scratch database afterwards |
| 2d | Store both dump files encrypted, access-restricted; they contain dates of birth | storage location recorded below; delete them on the date counsel sets |
| 3 | Snapshot: `php artisan lisan:verify-dob-removal --snapshot=dob-before.json` | "Snapshot written" (counts only, no personal data) |
| 4 | Maintenance window: `php artisan down` | site shows maintenance page |
| 5 | Move `database/migrations-pending/2026_12_09_200000_drop_date_of_birth_from_student_profiles.php` into `database/migrations/`; in the same commit remove the `date_of_birth` cast from `app/Models/StudentProfile.php`; deploy that commit | deploy succeeds |
| 6 | `php artisan migrate --force` | migration listed as ran |
| 7 | Verify: `php artisan lisan:verify-dob-removal --compare=dob-before.json` | exit code 0: column gone, profile count and age-band totals unchanged |
| 8 | `php artisan up`; smoke test: parent portal, learner dashboard, leaderboard on both sites | pages load |

### Rollback (only if step 7 or 8 fails)

1. `php artisan down`.
2. Re-add the column: `php artisan migrate:rollback --step=1` (brings back an empty `date_of_birth`).
3. Restore the values from the table dump into a scratch database, then copy them back:
   `pg_restore -h <host> -U <user> -d lisan_restore_check -t student_profiles student_profiles-before-dob-drop.dump`
   then, in `<db>`, using `dblink` or an export/import of `id, date_of_birth`: `UPDATE student_profiles s SET date_of_birth = r.date_of_birth FROM restored r WHERE r.id = s.id;`
4. Check: `SELECT COUNT(*) FROM student_profiles WHERE date_of_birth IS NOT NULL;` equals `with_dob` in `dob-before.json`.
5. Revert the deploy commit from step 5; `php artisan up`; report to the owner.

If the whole database is in doubt, restore the full dump from step 2a instead (all writes since the backup are lost; keep the maintenance window short for that reason).

### Sign-off per environment

| Environment | Owner go-ahead (reference, date) | Backup location | Step 7 result | Done by, date |
|---|---|---|---|---|
| local dev | | | | |
| staging | | | | |
| production | | | | |
