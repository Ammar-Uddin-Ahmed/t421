<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F-113 prerequisites, enforced on the server (write side): a course can name courses that must be completed before a
 * learner may order it, and a lesson can name lessons (in any course) that must be completed before it can be completed.
 * The read side (locked lessons, the "complete these first" list) uses the same checks.
 */
class PrerequisiteService
{
    /**
     * Required courses the learner has not completed yet.
     *
     * @return Collection<int, Course>
     */
    public function missingCourses(User $user, Course $course): Collection
    {
        $required = $course->prerequisites()->get();
        if ($required->isEmpty()) {
            return $required;
        }

        $done = $this->completedCourseIds($user);

        return $required->reject(fn (Course $c): bool => in_array($c->id, $done, true))->values();
    }

    /** @return list<int> */
    public function completedCourseIds(User $user): array
    {
        return Enrollment::query()->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('status', EnrollmentStatus::Completed)->orWhere('progress_percent', '>=', 100))
            ->pluck('course_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    /**
     * Required lessons of these lessons that the learner has not completed, keyed by lesson id.
     *
     * @param  Collection<int, Lesson>  $lessons
     * @return array<int, list<int>>
     */
    public function missingLessonsFor(User $user, Collection $lessons): array
    {
        $ids = $lessons->pluck('id');
        $links = DB::table('lesson_prerequisites')->whereIn('lesson_id', $ids)->get(['lesson_id', 'required_lesson_id']);
        if ($links->isEmpty()) {
            return [];
        }

        $done = DB::table('lesson_progress')->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
            ->where('enrollments.user_id', $user->id)->whereIn('lesson_progress.lesson_id', $links->pluck('required_lesson_id'))
            ->pluck('lesson_progress.lesson_id')->map(fn ($id): int => (int) $id)->all();

        $missing = [];
        foreach ($links as $link) {
            if (! in_array((int) $link->required_lesson_id, $done, true)) {
                $missing[(int) $link->lesson_id][] = (int) $link->required_lesson_id;
            }
        }

        return $missing;
    }

    /** @return list<int> */
    public function missingLessons(User $user, Lesson $lesson): array
    {
        return $this->missingLessonsFor($user, collect([$lesson]))[$lesson->id] ?? [];
    }
}
