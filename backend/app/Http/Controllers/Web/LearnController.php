<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LiveSession;
use App\Services\ChatService;
use App\Services\GamificationService;
use App\Services\LiveSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LearnController extends Controller
{
    public function show(Request $request, Enrollment $enrollment): View
    {
        $this->authorizeEnrollment($request, $enrollment);

        $enrollment->load(['course.track', 'course.modules.lessons', 'course.materials', 'cohort.tutor.tutorProfile', 'cohort.liveSessions', 'cohort.conversation']);

        return view('learn.show', [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'completedIds' => $enrollment->completedLessons()->pluck('lessons.id')->all(),
        ]);
    }

    public function lesson(Request $request, Enrollment $enrollment, Lesson $lesson): View
    {
        $this->authorizeEnrollment($request, $enrollment);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $enrollment->load('course.track', 'course.modules.lessons');
        $lessons = $enrollment->course->modules->flatMap->lessons->values();
        $index = $lessons->search(fn ($l) => $l->id === $lesson->id);

        return view('learn.lesson', [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'lesson' => $lesson,
            'previous' => $index > 0 ? $lessons[$index - 1] : null,
            'next' => $lessons[$index + 1] ?? null,
            'isCompleted' => $enrollment->completedLessons()->whereKey($lesson->id)->exists(),
            'hasQuiz' => $lesson->quiz()->where('is_published', true)->exists(),
        ]);
    }

    public function complete(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification): RedirectResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $enrollment->completedLessons()->syncWithoutDetaching([$lesson->id => ['completed_at' => now()]]);
        $enrollment->recalculateProgress();

        $gamification->recordActivity($request->user());
        $pointsAwarded = $gamification->awardForLesson($request->user(), $lesson);

        $next = $request->input('next');
        $message = $pointsAwarded > 0
            ? __('Lesson completed. Great work!').' '.__('+:count points', ['count' => $pointsAwarded])
            : __('Lesson completed. Great work!');

        return $next
            ? redirect()->route('learn.lesson', [$enrollment, $next])->with('status', $message)
            : redirect()->route('learn.show', $enrollment)->with('status', $message);
    }

    public function join(Request $request, LiveSession $liveSession, LiveSessionService $live): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $liveSession->tutor_id === $user->id || $user->isEnrolledIn($liveSession->cohort), 403);

        if (! $liveSession->isJoinable() && $liveSession->tutor_id !== $user->id) {
            return back()->with('error', __('This session is not open yet. You can join 10 minutes before it starts.'));
        }

        return redirect()->away($live->joinUrlFor($liveSession, $user));
    }

    public function messageTutor(Request $request, Enrollment $enrollment, ChatService $chat): RedirectResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        $tutor = $enrollment->cohort->tutor;
        abort_unless($tutor, 404);

        $conversation = $chat->directConversation($request->user(), $tutor, $enrollment->cohort);

        return redirect()->route('chat', $conversation);
    }

    private function authorizeEnrollment(Request $request, Enrollment $enrollment): void
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
    }
}
