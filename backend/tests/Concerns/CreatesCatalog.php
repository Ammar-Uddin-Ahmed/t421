<?php

namespace Tests\Concerns;

use App\Enums\CohortStatus;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Track;
use App\Models\User;

trait CreatesCatalog
{
    /**
     * Create a published course (with one module and two lessons) and an open cohort taught by a tutor.
     */
    protected function createCohort(string $trackCode = 'pro', string $price = '1000.00', array $cohortOverrides = []): Cohort
    {
        $track = Track::firstOrCreate(['code' => $trackCode], [
            'slug' => $trackCode === 'pro' ? 'professionals' : 'quran',
            'name_en' => $trackCode === 'pro' ? 'Lisan Pro' : 'Lisan Quran',
            'name_ar' => $trackCode === 'pro' ? 'لسان المهني' : 'لسان القرآن',
        ]);

        $course = Course::create([
            'track_id' => $track->id,
            'slug' => 'course-'.uniqid(),
            'title_en' => 'Business Arabic Foundations',
            'title_ar' => 'أساسيات العربية للأعمال',
            'price' => $price,
            'duration_weeks' => 4,
            'is_published' => true,
        ]);

        $module = $course->modules()->create(['title_en' => 'Module 1', 'title_ar' => 'الوحدة ١']);
        $module->lessons()->createMany([
            ['title_en' => 'Lesson 1', 'title_ar' => 'الدرس ١', 'sort' => 1],
            ['title_en' => 'Lesson 2', 'title_ar' => 'الدرس ٢', 'sort' => 2],
        ]);

        return Cohort::create([
            'course_id' => $course->id,
            'tutor_id' => User::factory()->tutor()->create()->id,
            'name' => 'Test cohort',
            'starts_on' => now()->addWeek()->toDateString(),
            'weekly_day' => 1,
            'weekly_time' => '18:00',
            'status' => CohortStatus::Open,
            ...$cohortOverrides,
        ]);
    }
}
