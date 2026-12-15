<?php

namespace App\Services;

use App\Enums\CohortAudience;
use App\Enums\EnrollmentStatus;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Enrollment;

/**
 * A parent adds a course for their child (owner decision 2026-12-13). The parent picks one of this site's published
 * courses and an open group, and pays at the usual checkout; the order and invoice are the parent's, the seat goes to
 * the child's learner account. The usual group rules apply (open, seats left, men and women groups, prerequisites).
 * Needs active consent, and kids mode with the parent hand-over, because that is the only way the child opens the course.
 */
class ChildCourseService
{
    public function __construct(private AppProfile $profile, private Features $features, private ConsentService $consents) {}

    /** True when the parent can add a course for this child now. */
    public function canAdd(ChildProfile $child): bool
    {
        return $this->features->enabled('kids_mode')
            && $this->features->enabled('kids_handover')
            && (bool) $child->age_band?->isChild()
            && $this->consents->activeFor($child) !== null;
    }

    /**
     * The child's courses: active seats of the child's learner account on this site.
     *
     * @return list<array{enrollment_id: int, course: string, slug: string, group: string, progress: int}>
     */
    public function enrolled(ChildProfile $child): array
    {
        if ($child->learner_id === null) {
            return [];
        }

        return Enrollment::query()
            ->where('user_id', $child->learner_id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['course', 'cohort'])
            ->latest('enrolled_at')
            ->get()
            ->filter(fn (Enrollment $e): bool => $this->profile->showsCourse($e->course))
            ->map(fn (Enrollment $e): array => [
                'enrollment_id' => $e->id,
                'course' => $e->course->tr('title'),
                'slug' => $e->course->slug,
                'group' => (string) $e->cohort?->name,
                'progress' => (int) $e->progress_percent,
            ])
            ->values()
            ->all();
    }

    /**
     * This site's courses with the groups the child can join. Groups the child already has a seat in are left out.
     *
     * @return list<array{id: int, title: string, slug: string, level: ?string, price: string, price_with_vat: string, currency: string, groups: list<array{id: int, name: string, starts_on: string, schedule: string, seats_left: int}>}>
     */
    public function available(ChildProfile $child): array
    {
        $learner = $child->learner;
        $taken = $learner ? $learner->activeEnrollments()->pluck('cohort_id')->all() : [];

        return Course::published()
            ->visibleIn($this->profile->key())
            ->with('openCohorts')
            ->orderBy('price')
            ->get()
            ->map(function (Course $course) use ($learner, $taken): array {
                $groups = $course->openCohorts
                    ->filter(fn (Cohort $c): bool => $c->isEnrollable() && ! in_array($c->id, $taken, true) && ($learner === null ? in_array($c->audience, [null, CohortAudience::Mixed], true) : $c->admits($learner)))
                    ->map(fn (Cohort $c): array => [
                        'id' => $c->id,
                        'name' => (string) $c->name,
                        'starts_on' => $c->starts_on->toDateString(),
                        'schedule' => $c->scheduleLabel(),
                        'seats_left' => $c->seatsLeft(),
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $course->id,
                    'title' => $course->tr('title'),
                    'slug' => $course->slug,
                    'level' => $course->level?->label(),
                    'price' => (string) $course->price,
                    'price_with_vat' => $course->priceWithVat(),
                    'currency' => (string) config('lisan.currency'),
                    'groups' => $groups,
                ];
            })
            ->values()
            ->all();
    }
}
