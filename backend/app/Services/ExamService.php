<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\ExamSession;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Timed exams (F-073). The server starts the clock and keeps the deadline; answers that arrive after the deadline
 * plus a short network grace are refused and the sitting is closed with what was received in time (nothing).
 */
class ExamService
{
    /** Seconds allowed after the deadline for a slow connection. */
    public const GRACE_SECONDS = 60;

    public function __construct(private QuizService $quizzes) {}

    public function attemptsUsed(User $user, Quiz $quiz): int
    {
        return $quiz->attempts()->where('user_id', $user->id)->count();
    }

    public function attemptsLeft(User $user, Quiz $quiz): ?int
    {
        return $quiz->max_attempts === null ? null : max(0, $quiz->max_attempts - $this->attemptsUsed($user, $quiz));
    }

    public function openSession(User $user, Quiz $quiz): ?ExamSession
    {
        return $quiz->examSessions()->where('user_id', $user->id)->whereNull('quiz_attempt_id')->latest('id')->first();
    }

    /** Starts a sitting, or returns the one already running so a reload never resets the clock. */
    public function start(User $user, Quiz $quiz): ExamSession
    {
        abort_unless($quiz->isExam(), 404);

        if ($open = $this->openSession($user, $quiz)) {
            if (! $this->isPastGrace($open)) {
                return $open;
            }
            $this->closeExpired($user, $quiz, $open);
        }

        if ($this->attemptsLeft($user, $quiz) === 0) {
            throw ValidationException::withMessages(['exam' => __('You have used all your attempts for this exam.')]);
        }

        return $quiz->examSessions()->create([
            'user_id' => $user->id,
            'started_at' => now(),
            'expires_at' => $quiz->time_limit_minutes ? now()->addMinutes($quiz->time_limit_minutes) : null,
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $answers
     * @return array<string, mixed>
     */
    public function submit(User $user, Quiz $quiz, array $answers): array
    {
        abort_unless($quiz->isExam(), 404);
        $session = $this->openSession($user, $quiz);

        if (! $session) {
            throw ValidationException::withMessages(['exam' => __('Start the exam before sending answers.')]);
        }

        $late = $this->isPastGrace($session);
        $result = $this->quizzes->attempt($user, $quiz, $late ? [] : $answers);
        $session->update(['quiz_attempt_id' => $result['attempt_id']]);

        if ($result['passed']) {
            $this->issueCertificates($user, $quiz);
        }

        return [...$result, 'late' => $late, 'attempts_left' => $this->attemptsLeft($user, $quiz)];
    }

    private function isPastGrace(ExamSession $session): bool
    {
        return $session->expires_at !== null && now()->greaterThan($session->expires_at->copy()->addSeconds(self::GRACE_SECONDS));
    }

    private function closeExpired(User $user, Quiz $quiz, ExamSession $session): void
    {
        $result = $this->quizzes->attempt($user, $quiz, []);
        $session->update(['quiz_attempt_id' => $result['attempt_id']]);
    }

    private function issueCertificates(User $user, Quiz $quiz): void
    {
        $courseId = $quiz->lesson->module->course_id;
        $user->activeEnrollments()->where('course_id', $courseId)->get()
            ->each(fn (Enrollment $enrollment) => app(CertificateService::class)->issueIfEligible($enrollment));
    }
}
