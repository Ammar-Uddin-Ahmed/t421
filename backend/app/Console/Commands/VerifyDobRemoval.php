<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only check around the date-of-birth removal (database/migrations-pending/README.md).
 *   --snapshot=FILE  before the drop: save row counts and age-band totals to FILE (JSON, no personal data).
 *   --compare=FILE   after the drop: confirm the column is gone and every count matches the snapshot.
 * Exit code 0 = OK, 1 = mismatch or problem. It never changes data.
 */
class VerifyDobRemoval extends Command
{
    protected $signature = 'lisan:verify-dob-removal {--snapshot= : Write the "before" snapshot to this file} {--compare= : Compare the current state with this snapshot}';

    protected $description = 'Snapshot and verify counts around the date_of_birth removal (read-only)';

    public function handle(): int
    {
        $state = $this->state();

        if ($path = $this->option('snapshot')) {
            if (! $state['has_dob_column']) {
                $this->error('The date_of_birth column is already gone; a "before" snapshot is not possible.');

                return self::FAILURE;
            }
            file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT));
            $this->info("Snapshot written to {$path}: {$state['profiles']} profiles, {$state['with_dob']} with a date of birth.");

            return self::SUCCESS;
        }

        if ($path = $this->option('compare')) {
            $before = json_decode((string) @file_get_contents($path), true);
            if (! is_array($before)) {
                $this->error("Cannot read snapshot {$path}.");

                return self::FAILURE;
            }

            $problems = [];
            if ($state['has_dob_column']) {
                $problems[] = 'date_of_birth column still exists';
            }
            if ($state['profiles'] !== $before['profiles']) {
                $problems[] = "profile count changed: {$before['profiles']} -> {$state['profiles']}";
            }
            if ($state['age_bands'] != $before['age_bands']) {
                $problems[] = 'age-band totals changed';
            }

            foreach ($problems as $problem) {
                $this->error($problem);
            }
            if ($problems === []) {
                $this->info('Verified: column removed, profile count and age-band totals unchanged.');
            }

            return $problems === [] ? self::SUCCESS : self::FAILURE;
        }

        $this->line(json_encode($state, JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }

    /** @return array{has_dob_column: bool, profiles: int, with_dob: int, age_bands: array<string, int>, taken_at: string} */
    private function state(): array
    {
        $hasDob = Schema::hasColumn('student_profiles', 'date_of_birth');

        return [
            'has_dob_column' => $hasDob,
            'profiles' => DB::table('student_profiles')->count(),
            'with_dob' => $hasDob ? DB::table('student_profiles')->whereNotNull('date_of_birth')->count() : 0,
            'age_bands' => DB::table('student_profiles')->selectRaw("COALESCE(age_band, 'none') as band, COUNT(*) as n")
                ->groupBy('band')->orderBy('band')->pluck('n', 'band')->map(fn ($n): int => (int) $n)->all(),
            'taken_at' => now()->toIso8601String(),
        ];
    }
}
