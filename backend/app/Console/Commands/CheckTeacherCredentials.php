<?php

namespace App\Console\Commands;

use App\Services\TeacherService;
use Illuminate\Console\Command;

/** F-062, daily: verified teachers whose checked credentials have all expired become lapsed (recorded in the audit log). */
class CheckTeacherCredentials extends Command
{
    protected $signature = 'lisan:check-teacher-credentials';

    protected $description = 'Mark teachers as lapsed when every checked credential has expired.';

    public function handle(TeacherService $teachers): int
    {
        $this->info($teachers->lapseExpired().' teacher(s) lapsed.');

        return self::SUCCESS;
    }
}
