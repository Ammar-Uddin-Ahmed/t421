# Pending migrations (do not run without approval)

Migrations here are prepared but not part of `database/migrations`, so `php artisan migrate` ignores them.

## 2026_12_09_200000_drop_date_of_birth_from_student_profiles.php

Approved by the owner on 9 Dec 2026, to run later, one environment at a time:

1. `php artisan lisan:check-age-bands` must report that every row with a date of birth has an age band (exit code 0).
2. **Back up the database** and check that the backup restores. The drop cannot be undone; rolling back restores an empty column only.
3. Move the file into `database/migrations/` and run `php artisan migrate`.
4. Remove the deprecated `date_of_birth` cast from `app/Models/StudentProfile.php` in the same change.
