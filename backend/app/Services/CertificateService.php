<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\QuizKind;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Quiz;
use Illuminate\Support\Str;

/**
 * Certificates of completion (F-074). Issued once per enrollment when every lesson is complete and every published
 * exam in the course is passed. A certificate states completion of a course on this platform only; it is not an
 * accreditation (P0-07).
 */
class CertificateService
{
    public function isEligible(Enrollment $enrollment): bool
    {
        if (! $enrollment->isActive() || $enrollment->progress_percent < 100) {
            return false;
        }

        $exams = Quiz::query()
            ->where('kind', QuizKind::Exam)
            ->where('is_published', true)
            ->whereHas('lesson.module', fn ($q) => $q->where('course_id', $enrollment->course_id))
            ->pluck('id');

        if ($exams->isEmpty()) {
            return true;
        }

        $passed = $enrollment->user->quizAttempts()->whereIn('quiz_id', $exams)->where('passed', true)->distinct()->count('quiz_id');

        return $passed === $exams->count();
    }

    public function issueIfEligible(Enrollment $enrollment): ?Certificate
    {
        if ($enrollment->certificate) {
            return $enrollment->certificate;
        }

        if (! $this->isEligible($enrollment)) {
            return null;
        }

        $enrollment->update(['status' => EnrollmentStatus::Completed, 'completed_at' => $enrollment->completed_at ?? now()]);

        return $enrollment->certificate()->create([
            'number' => $this->newNumber(),
            'issued_at' => now(),
        ]);
    }

    /** Hard to guess, so a certificate page cannot be found by counting. */
    private function newNumber(): string
    {
        do {
            $number = 'LSN-'.now()->format('Y').'-'.strtoupper(Str::random(8));
        } while (Certificate::where('number', $number)->exists());

        return $number;
    }
}
