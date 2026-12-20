<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CohortResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\LiveSessionResource;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Services\AppProfile;
use App\Services\Features;
use App\Services\GamificationService;
use App\Services\LearningPathService;
use App\Services\LessonCompletion;
use App\Services\LessonGate;
use App\Services\WordMatchGame;
use App\Support\VideoEmbed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function index(Request $request, AppProfile $app): JsonResponse
    {
        // Each app lists only its own track's enrolments (Lisan Pro or Lisan Quran), as the web dashboard does.
        $enrollments = $request->user()->activeEnrollments()
            ->with(['course.track', 'cohort.tutor', 'cohort.liveSessions' => fn ($q) => $q->upcoming()->with(['tutor', 'cohort.course.track'])])
            ->latest('enrolled_at')
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => $app->showsCourse($enrollment->course))
            ->values();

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

    public function show(Request $request, Enrollment $enrollment, LessonGate $gate): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);

        $enrollment->load(['certificate', 'course.track', 'course.modules.lessons.quiz', 'course.materials', 'cohort.tutor', 'cohort.liveSessions.tutor', 'cohort.conversation']);
        $done = $enrollment->completedLessons()->pluck('lessons.id')->all();
        $lessonsWithPhrases = LessonPhrase::query()
            ->whereIn('lesson_id', $enrollment->course->modules->flatMap->lessons->pluck('id'))
            ->whereHas('variants', fn ($q) => $q->published())
            ->pluck('lesson_id')->all();
        // F-086: the word-match game needs enough reviewed phrases and is never offered on the Quran track.
        $phraseCounts = array_count_values($lessonsWithPhrases);
        $gamesAllowed = $enrollment->course->track?->code !== 'quran';
        $gateStates = $gate->states($enrollment);

        return response()->json(['data' => [
            'id' => $enrollment->id,
            'progress_percent' => $enrollment->progress_percent,
            'course' => new CourseResource($enrollment->course),
            'cohort' => new CohortResource($enrollment->cohort),
            'conversation_id' => $enrollment->cohort->conversation?->id,
            // F-074
            'certificate' => $enrollment->certificate ? [
                'number' => $enrollment->certificate->number,
                'issued_at' => $enrollment->certificate->issued_at->toIso8601String(),
                'url' => route('certificates.show', $enrollment->certificate->number),
            ] : null,
            'modules' => $enrollment->course->modules->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->tr('title'),
                'lessons' => $m->lessons->map(fn ($l) => [
                    'id' => $l->id,
                    'title' => $l->tr('title'),
                    // A lesson locked by an earlier lesson's quiz (LessonGate) keeps its content back until that quiz is submitted.
                    'content' => $gateStates[$l->id]['locked'] ? null : $l->tr('content'),
                    'transcript' => $gateStates[$l->id]['locked'] ? null : $l->tr('transcript'),
                    // D-3: child accounts never get a YouTube or Vimeo link, only self-hosted video.
                    'video_url' => $gateStates[$l->id]['locked'] ? null : VideoEmbed::publicUrlFor($l->video_url, $request->user()),
                    // The YouTube or Vimeo player link, so the mobile app plays it inside the app (null for a video file).
                    'video_embed_url' => $gateStates[$l->id]['locked'] ? null : VideoEmbed::embedUrlFor($l->video_url, $request->user()),
                    'quiz_submitted' => $gateStates[$l->id]['quiz_submitted'],
                    // The end-of-lesson quiz must be passed before this lesson can be completed (exams are not gated).
                    'quiz_required' => $gateStates[$l->id]['quiz_pending'],
                    'locked' => $gateStates[$l->id]['locked'],
                    'blocked_by_lesson_id' => $gateStates[$l->id]['blocked_by']?->id,
                    // F-113: what the learner will be able to do, and lessons (any course) to complete before this one.
                    'objectives' => $l->objectives(),
                    'prerequisite_lesson_ids' => $gateStates[$l->id]['prerequisites_missing'],
                    'duration_minutes' => $l->duration_minutes,
                    'completed' => in_array($l->id, $done, true),
                    'has_quiz' => (bool) $l->quiz?->is_published,
                    'has_exam' => (bool) ($l->quiz?->is_published && $l->quiz->isExam()),
                    'has_phrases' => in_array($l->id, $lessonsWithPhrases, true),
                    'has_game' => $gamesAllowed && ($phraseCounts[$l->id] ?? 0) >= WordMatchGame::MIN_PAIRS,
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

    public function completeLesson(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification, LessonCompletion $completion): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $result = $completion->complete($request->user(), $enrollment, $lesson);
        if (! $result['ok']) {
            return response()->json(['message' => LessonCompletion::blockMessage($result['block']), 'code' => $result['block']], 422);
        }

        return response()->json([
            'progress_percent' => $enrollment->progress_percent,
            'points_awarded' => $result['points_awarded'],
            'gamification' => $gamification->summary($request->user()),
        ]);
    }
}
