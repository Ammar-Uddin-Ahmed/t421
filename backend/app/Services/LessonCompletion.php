<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;

/**
 * Marks a lesson done for a learner: the lesson gate first (a required quiz, sequential unlock), then progress, the
 * streak and points. One place for the rules, used online (the lesson screen) and by offline sync (F-096).
 */
class LessonCompletion
{
    public function __construct(private LessonGate $gate, private GamificationService $gamification) {}

    /**
     * @return array{ok: true, points_awarded: int}|array{ok: false, block: string}
     */
    public function complete(User $user, Enrollment $enrollment, Lesson $lesson): array
    {
        if ($block = $this->gate->completionBlock($enrollment, $lesson)) {
            return ['ok' => false, 'block' => $block];
        }

        $enrollment->completedLessons()->syncWithoutDetaching([$lesson->id => ['completed_at' => now()]]);
        $enrollment->recalculateProgress();

        $this->gamification->recordActivity($user);

        return ['ok' => true, 'points_awarded' => $this->gamification->awardForLesson($user, $lesson)];
    }

    /** The message for a gate block, as the lesson screen shows it. */
    public static function blockMessage(string $block): string
    {
        return match ($block) {
            'quiz_required' => __('Take the quiz and submit your answers to complete this lesson.'),
            'prerequisites_required' => __('Complete the lessons this one builds on first.'),
            default => __('Finish the quiz in an earlier lesson first.'),
        };
    }
}
