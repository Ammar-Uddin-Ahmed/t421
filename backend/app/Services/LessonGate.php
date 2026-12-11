<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use Illuminate\Support\Collection;

/**
 * The end-of-lesson quiz gate, on both tracks (Lisan Pro and Lisan Quran), for the API and the web portal alike.
 *
 * A lesson with a published end-of-lesson quiz can only be marked complete once the learner has passed the quiz.
 * Until then, every later lesson in the course is locked. A lesson completed before this
 * rule existed does not lock anything. Exams are not gated here: they have their own rules (time limit, attempts,
 * and a passed exam for the certificate) and are taken after the lessons.
 *
 * F-113: a lesson can also name prerequisite lessons (in any course). Until they are completed the lesson cannot be
 * completed (`prerequisites_missing` lists their ids); its content stays readable.
 *
 * @phpstan-type LessonState array{quiz_submitted: bool, quiz_pending: bool, locked: bool, blocked_by: ?Lesson, prerequisites_missing: list<int>}
 */
class LessonGate
{
    public function __construct(private PrerequisiteService $prerequisites) {}

    /**
     * The state of every lesson of the enrollment's course, keyed by lesson id, in course order.
     *
     * @return Collection<int, LessonState>
     */
    public function states(Enrollment $enrollment): Collection
    {
        $enrollment->loadMissing('course.modules.lessons.quiz');
        $lessons = $enrollment->course->modules->flatMap->lessons->values();
        $completed = $enrollment->completedLessons()->pluck('lessons.id')->all();
        $quizIds = $lessons->map(fn (Lesson $lesson) => self::hasGatedQuiz($lesson) ? $lesson->quiz->id : null)->filter();
        $passed = QuizAttempt::where('user_id', $enrollment->user_id)
            ->where('passed', true)
            ->whereIn('quiz_id', $quizIds)
            ->distinct()
            ->pluck('quiz_id')
            ->all();

        $missing = $this->prerequisites->missingLessonsFor($enrollment->user, $lessons);
        $blocker = null;
        $states = collect();

        foreach ($lessons as $lesson) {
            $hasQuiz = self::hasGatedQuiz($lesson);
            $quizPassed = $hasQuiz && in_array($lesson->quiz->id, $passed, true);
            $quizPending = $hasQuiz && ! $quizPassed;

            $states[$lesson->id] = [
                'quiz_submitted' => $quizPassed,
                'quiz_pending' => $quizPending,
                'locked' => $blocker !== null,
                'blocked_by' => $blocker,
                'prerequisites_missing' => $missing[$lesson->id] ?? [],
            ];

            if ($blocker === null && $quizPending && ! in_array($lesson->id, $completed, true)) {
                $blocker = $lesson;
            }
        }

        return $states;
    }

    /** A published end-of-lesson (practice) quiz; exams are left out. */
    private static function hasGatedQuiz(Lesson $lesson): bool
    {
        return $lesson->quiz !== null && $lesson->quiz->is_published && ! $lesson->quiz->isExam();
    }

    /**
     * Why the lesson cannot be completed yet, or null when it can.
     *
     * @return 'quiz_required'|'lesson_locked'|'prerequisites_required'|null
     */
    public function completionBlock(Enrollment $enrollment, Lesson $lesson): ?string
    {
        $state = $this->states($enrollment)->get($lesson->id);

        return match (true) {
            $state === null => null,
            $state['locked'] => 'lesson_locked',
            $state['quiz_pending'] => 'quiz_required',
            $state['prerequisites_missing'] !== [] => 'prerequisites_required',
            default => null,
        };
    }
}
