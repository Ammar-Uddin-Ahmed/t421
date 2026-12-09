<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\LiveSession;
use App\Services\GamificationService;
use App\Services\VerseOfTheDay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification, VerseOfTheDay $verse): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect('/admin');
        }

        if ($user->isParent()) {
            return redirect()->route('parent.home');
        }

        if ($user->isTutor()) {
            return redirect('/tutor');
        }

        $enrollments = $user->activeEnrollments()
            ->with(['course.track', 'course.modules.lessons', 'cohort.tutor'])
            ->latest('enrolled_at')
            ->get();

        $nextSessions = LiveSession::query()
            ->whereIn('cohort_id', $enrollments->pluck('cohort_id'))
            ->with(['cohort.course.track', 'tutor'])
            ->upcoming()
            ->limit(4)
            ->get();

        $conversations = $user->conversations()->with(['latestMessage.user', 'participants'])->orderByDesc('last_message_at')->limit(4)->get();

        $user->load('studentProfile.preferredTrack');
        $progress = $gamification->summary($user);

        return view('dashboard', [
            'user' => $user,
            'quietMode' => (bool) $user->studentProfile?->quiet_mode,
            'streakCard' => $gamification->weekCard($progress['week'], app()->getLocale()),
            'dailyGoal' => $gamification->dailyGoal($user),
            'enrollments' => $enrollments,
            'nextSession' => $nextSessions->first(),
            'upcomingSessions' => $nextSessions->skip(1),
            'conversations' => $conversations,
            'progress' => $progress,
            'continueLesson' => $this->continueLesson($enrollments->first()),
            'verse' => $verse->today(),
        ]);
    }

    /** First lesson of the newest active enrollment that the learner has not completed yet, or null. */
    private function continueLesson(?Enrollment $enrollment): ?array
    {
        if (! $enrollment) {
            return null;
        }

        $done = $enrollment->completedLessons()->pluck('lessons.id')->all();

        foreach ($enrollment->course->modules as $module) {
            foreach ($module->lessons as $lesson) {
                if (! in_array($lesson->id, $done, true)) {
                    return ['enrollment' => $enrollment, 'module' => $module, 'lesson' => $lesson];
                }
            }
        }

        return null;
    }
}
