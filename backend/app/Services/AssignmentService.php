<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Assignments and grading (F-070). One submission per learner, editable until the tutor grades it. */
class AssignmentService
{
    public function canSee(User $user, Assignment $assignment): bool
    {
        return $assignment->is_published && $user->isEnrolledIn($assignment->cohort);
    }

    public function canGrade(User $user, Assignment $assignment): bool
    {
        return $user->isAdmin() || $assignment->cohort->tutor_id === $user->id;
    }

    public function submit(User $user, Assignment $assignment, string $body): AssignmentSubmission
    {
        abort_unless($this->canSee($user, $assignment), 404);

        $existing = $assignment->submissions()->where('user_id', $user->id)->first();
        if ($existing?->isGraded()) {
            throw ValidationException::withMessages(['body' => __('This assignment has already been graded.')]);
        }

        return $assignment->submissions()->updateOrCreate(
            ['user_id' => $user->id],
            ['body' => $body, 'submitted_at' => now()],
        );
    }

    public function grade(User $grader, AssignmentSubmission $submission, int $score, ?string $feedback): AssignmentSubmission
    {
        $assignment = $submission->assignment;
        abort_unless($this->canGrade($grader, $assignment), 403);

        if ($score < 0 || $score > $assignment->max_score) {
            throw ValidationException::withMessages(['score' => __('The score must be between 0 and :max.', ['max' => $assignment->max_score])]);
        }

        $submission->update([
            'score' => $score,
            'feedback' => $feedback,
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ]);

        return $submission;
    }

    public function isLate(AssignmentSubmission $submission): bool
    {
        $due = $submission->assignment->due_at;

        return $due !== null && $submission->submitted_at->greaterThan($due);
    }
}
