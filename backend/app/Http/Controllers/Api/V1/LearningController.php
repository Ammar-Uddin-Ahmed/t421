<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CohortResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\LiveSessionResource;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Services\Features;
use App\Services\GamificationService;
use App\Services\LearningPathService;
use App\Support\VideoEmbed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $enrollments = $request->user()->activeEnrollments()
            ->with(['course.track', 'cohort.tutor', 'cohort.liveSessions' => fn ($q) => $q->upcoming()->with(['tutor', 'cohort.course.track'])])
            ->latest('enrolled_at')
            ->get();

        $showSessions = $this->showsLiveSessions($request);

        return response()->json(['data' => $enrollments->map(fn (Enrollment $e) => [
            'id' => $e->id,
            'status' => $e->status->value,
            'progress_percent' => $e->progress_percent,
            'enrolled_at' => $e->enrolled_at?->toIso8601String(),
            'course' => new CourseResource($e->course),
            'cohort' => new CohortResource($e->cohort),
            'next_session' => $showSessions && $e->cohort->liveSessions->first() ? new LiveSessionResource($e->cohort->liveSessions->first()) : null,
        ])]);
    }

    public function show(Request $request, Enrollment $enrollment): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);

        $enrollment->load(['course.track', 'course.modules.lessons.quiz', 'course.materials', 'cohort.tutor', 'cohort.liveSessions.tutor', 'cohort.conversation']);
        $done = $enrollment->completedLessons()->pluck('lessons.id')->all();
        $lessonsWithPhrases = LessonPhrase::query()
            ->whereIn('lesson_id', $enrollment->course->modules->flatMap->lessons->pluck('id'))
            ->whereHas('variants', fn ($q) => $q->published())
            ->pluck('lesson_id')->all();

        return response()->json(['data' => [
            'id' => $enrollment->id,
            'progress_percent' => $enrollment->progress_percent,
            'course' => new CourseResource($enrollment->course),
            'cohort' => new CohortResource($enrollment->cohort),
            'conversation_id' => $enrollment->cohort->conversation?->id,
            'modules' => $enrollment->course->modules->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->tr('title'),
                'lessons' => $m->lessons->map(fn ($l) => [
                    'id' => $l->id,
                    'title' => $l->tr('title'),
                    'content' => $l->tr('content'),
                    // D-3: child accounts never get a YouTube or Vimeo link, only self-hosted video.
                    'video_url' => VideoEmbed::publicUrlFor($l->video_url, $request->user()),
                    'duration_minutes' => $l->duration_minutes,
                    'completed' => in_array($l->id, $done, true),
                    'has_quiz' => (bool) $l->quiz?->is_published,
                    'has_phrases' => in_array($l->id, $lessonsWithPhrases, true),
                ]),
            ]),
            'materials' => $enrollment->course->materials->map(fn ($m) => [
                'id' => $m->id, 'title' => $m->title, 'type' => $m->type, 'url' => $m->url,
            ]),
            'sessions' => LiveSessionResource::collection($this->showsLiveSessions($request) ? $enrollment->cohort->liveSessions : collect()),
        ]]);
    }

    /** Live classes are listed only while the live_sessions gate is on, and never to a child account (G-1). */
    private function showsLiveSessions(Request $request): bool
    {
        return app(Features::class)->enabled('live_sessions') && ! $request->user()->isMinor();
    }

    public function path(Request $request, Enrollment $enrollment, LearningPathService $path): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);

        return response()->json(['data' => [
            'enrollment_id' => $enrollment->id,
            ...$path->forEnrollment($enrollment),
        ]]);
    }

    public function completeLesson(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $enrollment->completedLessons()->syncWithoutDetaching([$lesson->id => ['completed_at' => now()]]);
        $enrollment->recalculateProgress();

        $gamification->recordActivity($request->user());
        $pointsAwarded = $gamification->awardForLesson($request->user(), $lesson);

        return response()->json([
            'progress_percent' => $enrollment->progress_percent,
            'points_awarded' => $pointsAwarded,
            'gamification' => $gamification->summary($request->user()),
        ]);
    }
}
