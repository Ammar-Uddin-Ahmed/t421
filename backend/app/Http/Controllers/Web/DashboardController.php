<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\LiveSession;
use App\Models\Track;
use App\Services\AppProfile;
use App\Services\ChatService;
use App\Services\Features;
use App\Services\GamificationService;
use App\Services\VerseOfTheDay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification, VerseOfTheDay $verse, AppProfile $site): View|RedirectResponse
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

        // Kids mode (F-117): child learners get their own simple home while the flag is on.
        if ($user->isMinor() && app(Features::class)->enabled('kids_mode')) {
            return redirect()->route('kids.home');
        }

        // F-094: scholars are not learners. Verified scholars work in their portal; the others see where their check is.
        if ($user->isScholar()) {
            return $user->scholarProfile?->isVerified()
                ? redirect('/scholar')
                : view('scholar-status', ['status' => $user->scholarProfile?->verification_status ?? 'unregistered']);
        }

        $allEnrollments = $user->activeEnrollments()
            ->with(['course.track', 'course.modules.lessons', 'cohort.tutor'])
            ->latest('enrolled_at')
            ->get();

        // Each site lists only its own track's enrolments (Pro or Quran); the combined site lists all of them.
        [$enrollments, $otherEnrollments] = $allEnrollments->partition(fn (Enrollment $enrollment): bool => $site->shows($enrollment->course->track));
        $enrollments = $enrollments->values();

        // Live classes are listed only while the live_sessions gate is on, and never for a child account (G-1).
        $nextSessions = app(Features::class)->enabled('live_sessions') && ! $user->isMinor()
            ? LiveSession::query()
                ->whereIn('cohort_id', $enrollments->pluck('cohort_id'))
                ->with(['cohort.course.track', 'tutor'])
                ->upcoming()
                ->limit(4)
                ->get()
            : collect();

        // Chat previews only for accounts that may use chat (F-101).
        $conversations = $user->isMinor() && ! app(Features::class)->enabled('chat_for_minors') ? collect() : $user->conversations()->with(['latestMessage.user', 'participants'])->orderByDesc('last_message_at')->limit(4)->get();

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
            'blockedIds' => app(ChatService::class)->blockedIds($user),
            'progress' => $progress,
            'continueLesson' => $this->continueLesson($enrollments->first()),
            'verse' => $verse->today(),
            'sisterSite' => $this->sisterSite($site, $otherEnrollments->count()),
        ]);
    }

    /**
     * Card data for the sister site when the learner has enrolments on the track this site does not show, or null.
     *
     * @return array{track: string, count: int, url: string|null}|null
     */
    private function sisterSite(AppProfile $site, int $hiddenCount): ?array
    {
        if ($hiddenCount === 0 || $site->trackCode() === null) {
            return null;
        }

        $otherTrack = $site->trackCode() === Track::QURAN ? Track::PRO : Track::QURAN;

        return ['track' => $otherTrack, 'count' => $hiddenCount, 'url' => $site->urlFor($otherTrack)];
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
