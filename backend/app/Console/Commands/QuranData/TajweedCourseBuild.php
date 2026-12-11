<?php

namespace App\Console\Commands\QuranData;

use App\Models\User;
use App\Services\TajweedCourse;
use Illuminate\Console\Command;
use RuntimeException;

/** Builds the tajweed course outline (F-014): unpublished, with a draft content item per lesson for scholar review. */
class TajweedCourseBuild extends Command
{
    protected $signature = 'quran:tajweed-course {--author= : Email of the staff member who owns the draft lesson items}';

    protected $description = 'Create the tajweed rules course structure (no lesson text; lessons wait for scholar review)';

    public function handle(TajweedCourse $course): int
    {
        $author = $this->option('author')
            ? User::query()->where('email', $this->option('author'))->first()
            : User::query()->where('role', 'admin')->orderBy('id')->first();
        if ($author === null) {
            $this->error('No author found. Pass --author=<staff email>.');

            return self::FAILURE;
        }

        try {
            $built = $course->build($author);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Tajweed course \"{$built->slug}\" is ready (unpublished). Lessons open as scholars approve them.");

        return self::SUCCESS;
    }
}
