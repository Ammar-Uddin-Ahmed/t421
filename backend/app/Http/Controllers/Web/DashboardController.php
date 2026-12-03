<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LiveSession;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect('/admin');
        }

        if ($user->isTutor()) {
            return redirect('/tutor');
        }

        $enrollments = $user->activeEnrollments()
            ->with(['course.track', 'cohort.tutor'])
            ->latest('enrolled_at')
            ->get();

        $nextSessions = LiveSession::query()
            ->whereIn('cohort_id', $enrollments->pluck('cohort_id'))
            ->with(['cohort.course.track', 'tutor'])
            ->upcoming()
            ->limit(4)
            ->get();

        $conversations = $user->conversations()->with(['latestMessage.user', 'participants'])->orderByDesc('last_message_at')->limit(4)->get();

        return view('dashboard', [
            'user' => $user->load('studentProfile.preferredTrack'),
            'enrollments' => $enrollments,
            'nextSession' => $nextSessions->first(),
            'upcomingSessions' => $nextSessions->skip(1),
            'conversations' => $conversations,
            'progress' => $gamification->summary($user),
        ]);
    }
}
