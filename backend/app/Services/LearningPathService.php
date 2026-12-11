<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\LessonPhrase;

/**
 * The path rule in one place: modules are units, lessons are steps, `lesson_progress` says what is done.
 * The first incomplete step is `now`. Later incomplete steps are `locked` while `lisan.learning.sequential_unlock` is on,
 * and `open` (nothing is locked) when it is off. A unit is `complete` when all its steps are, `now` when it holds the first
 * incomplete step, otherwise `locked` (or `open` with the switch off). Units without lessons are left out.
 * A step behind an unsubmitted end-of-lesson quiz (LessonGate) is always `locked`, whatever the switch says.
 */
class LearningPathService
{
    public function __construct(private LessonGate $gate) {}

    /**
     * @return array{sequential_unlock: bool, current_lesson_id: int|null, units: array<int, array<string, mixed>>}
     */
    public function forEnrollment(Enrollment $enrollment): array
    {
        $sequential = (bool) config('lisan.learning.sequential_unlock');
        $modules = $enrollment->course->modules()->with('lessons')->get()->filter(fn ($module) => $module->lessons->isNotEmpty());

        $done = $enrollment->completedLessons()->pluck('lessons.id')->all();
        $withPhrases = LessonPhrase::query()
            ->whereIn('lesson_id', $modules->flatMap->lessons->pluck('id'))
            ->whereHas('variants', fn ($q) => $q->published())
            ->pluck('lesson_id')->all();

        $currentLessonId = $modules->flatMap->lessons->first(fn ($lesson) => ! in_array($lesson->id, $done, true))?->id;
        $lockedState = $sequential ? 'locked' : 'open';
        $gateStates = $this->gate->states($enrollment);

        $units = $modules->map(function ($module) use ($done, $withPhrases, $currentLessonId, $lockedState, $gateStates): array {
            $steps = $module->lessons->map(fn ($lesson): array => [
                'id' => $lesson->id,
                'title' => $lesson->tr('title'),
                'state' => match (true) {
                    in_array($lesson->id, $done, true) => 'complete',
                    $lesson->id === $currentLessonId => 'now',
                    $gateStates[$lesson->id]['locked'] ?? false => 'locked',
                    default => $lockedState,
                },
                'duration_minutes' => $lesson->duration_minutes,
                'has_phrases' => in_array($lesson->id, $withPhrases, true),
            ]);

            $completed = $steps->where('state', 'complete')->count();

            return [
                'id' => $module->id,
                'title' => $module->tr('title'),
                'state' => match (true) {
                    $completed === $steps->count() => 'complete',
                    $steps->contains('state', 'now') => 'now',
                    default => $lockedState,
                },
                'completed_steps' => $completed,
                'total_steps' => $steps->count(),
                'steps' => $steps->values()->all(),
            ];
        });

        return [
            'sequential_unlock' => $sequential,
            'current_lesson_id' => $currentLessonId,
            'units' => $units->values()->all(),
        ];
    }
}
