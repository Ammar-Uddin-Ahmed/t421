<?php

namespace App\Services;

use App\Enums\QuizKind;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\User;

/**
 * The learner's transcript (F-073): every course with progress, quiz and exam results, graded assignments and the
 * certificate. Results are never behind a payment: a refunded or cancelled course still shows what was earned.
 */
class TranscriptService
{
    /** @return list<array<string, mixed>> */
    public function forUser(User $user): array
    {
        $attempts = $user->quizAttempts()->get()->groupBy('quiz_id');
        $submissions = $user->assignmentSubmissions()->with('assignment')->get()->groupBy(fn ($s) => $s->assignment->cohort_id);

        return $user->enrollments()
            ->with(['course.track', 'cohort', 'certificate'])
            ->orderByDesc('enrolled_at')
            ->get()
            ->map(function (Enrollment $enrollment) use ($attempts, $submissions): array {
                $quizzes = Quiz::query()
                    ->where('is_published', true)
                    ->whereHas('lesson.module', fn ($q) => $q->where('course_id', $enrollment->course_id))
                    ->with('lesson')
                    ->get()
                    ->filter(fn (Quiz $quiz) => $attempts->has($quiz->id) || $quiz->kind === QuizKind::Exam)
                    ->map(function (Quiz $quiz) use ($attempts): array {
                        $mine = $attempts->get($quiz->id, collect());

                        return [
                            'quiz_id' => $quiz->id,
                            'title' => $quiz->tr('title'),
                            'kind' => $quiz->kind->value,
                            'best_score_percent' => $mine->max('score_percent'),
                            'passed' => $mine->contains('passed', true),
                            'attempts' => $mine->count(),
                        ];
                    })->values()->all();

                $assignments = $submissions->get($enrollment->cohort_id, collect())
                    ->map(fn ($s): array => [
                        'assignment_id' => $s->assignment_id,
                        'title' => $s->assignment->title,
                        'score' => $s->score,
                        'max_score' => $s->assignment->max_score,
                        'feedback' => $s->feedback,
                        'graded_at' => $s->graded_at?->toIso8601String(),
                    ])->values()->all();

                return [
                    'enrollment_id' => $enrollment->id,
                    'course' => $enrollment->course->tr('title'),
                    'track' => $enrollment->course->track->tr('name'),
                    'cohort' => $enrollment->cohort->name,
                    'status' => $enrollment->status->value,
                    'status_label' => $enrollment->status->label(),
                    'progress_percent' => $enrollment->progress_percent,
                    'enrolled_at' => $enrollment->enrolled_at?->toIso8601String(),
                    'completed_at' => $enrollment->completed_at?->toIso8601String(),
                    'quizzes' => $quizzes,
                    'assignments' => $assignments,
                    'certificate' => $enrollment->certificate ? [
                        'number' => $enrollment->certificate->number,
                        'issued_at' => $enrollment->certificate->issued_at->toIso8601String(),
                        'url' => route('certificates.show', $enrollment->certificate->number),
                    ] : null,
                ];
            })->all();
    }
}
