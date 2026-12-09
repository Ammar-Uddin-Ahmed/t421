<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pre-flight for dropping student_profiles.date_of_birth: every row that still has a date of birth must already have
 * an age_band, so nothing is lost. Read-only. Exit code 0 means safe to proceed (after a backup), 1 means do not drop.
 */
class CheckAgeBands extends Command
{
    protected $signature = 'lisan:check-age-bands';

    protected $description = 'Check that every student profile with a date of birth has an age band (read-only)';

    public function handle(): int
    {
        if (! Schema::hasColumn('student_profiles', 'date_of_birth')) {
            $this->info('The date_of_birth column is already gone. Nothing to check.');

            return self::SUCCESS;
        }

        $withDob = DB::table('student_profiles')->whereNotNull('date_of_birth')->count();
        $missing = DB::table('student_profiles')->whereNotNull('date_of_birth')->whereNull('age_band')->pluck('id');

        $this->line("Rows with a date of birth: {$withDob}");

        if ($missing->isNotEmpty()) {
            $this->error("Rows with a date of birth but NO age band: {$missing->count()} (ids: {$missing->take(20)->implode(', ')})");
            $this->line('Do not drop the column. Fix these rows first (ages under 3 have no band).');

            return self::FAILURE;
        }

        $this->info('Every row with a date of birth has an age band. Take and check a backup before running the pending drop migration.');

        return self::SUCCESS;
    }
}
