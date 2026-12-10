<?php

namespace App\Observers;

use App\Models\Cohort;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * F-062: a group can only be given to a verified teacher. Checked whenever the teacher of a group is set or changed,
 * so groups that already have a teacher keep working while that teacher's check is pending.
 */
class CohortTutorObserver
{
    public function saving(Cohort $cohort): void
    {
        if ($cohort->tutor_id === null || ! $cohort->isDirty('tutor_id')) {
            return;
        }

        $tutor = User::query()->with('tutorProfile')->find($cohort->tutor_id);
        if (! $tutor?->tutorProfile?->isVerified()) {
            throw ValidationException::withMessages(['tutor_id' => __('Only a verified teacher can be given a group. Verify the teacher first (People › Teachers).')]);
        }
    }
}
