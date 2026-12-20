<?php

namespace App\Http\Controllers\Web;

use App\Enums\CourseLevel;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LiveSession;
use App\Services\AppProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * F-097 web parity: website pages for mobile screens the websites did not have yet. The course search (mobile
 * Courses screen) and the live class schedule (mobile Live tab). Both list only what this site's app shows (F-104).
 */
class ParityController extends Controller
{
    /** Course catalogue with search and level filter, like the app's Courses screen. */
    public function courses(Request $request, AppProfile $profile): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'in:'.implode(',', array_column(CourseLevel::cases(), 'value'))],
        ]);
        $term = trim((string) ($data['q'] ?? ''));

        $courses = Course::published()
            ->visibleIn($profile->key())
            ->with(['track', 'dialect', 'openCohorts'])
            ->withCount('lessons')
            ->when($data['level'] ?? null, fn ($q, $level) => $q->where('level', $level))
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term): void {
                $like = '%'.mb_strtolower($term).'%';
                $w->whereRaw('lower(title_en) like ?', [$like])->orWhere('title_ar', 'like', '%'.$term.'%')
                    ->orWhereRaw('lower(summary_en) like ?', [$like]);
            }))
            ->orderBy('track_id')
            ->orderBy('price')
            ->get();

        return view('courses.index', ['courses' => $courses, 'term' => $term, 'level' => $data['level'] ?? '']);
    }

    /** Upcoming live classes of the learner's cohorts (or the tutor's), like the app's Live tab. Never for a child. */
    public function live(Request $request, AppProfile $profile): View
    {
        $user = $request->user();
        abort_if($user->isMinor(), 403, __('Live classes are not available for child accounts.'));

        $cohortIds = $user->isTutor() ? $user->taughtCohorts()->pluck('id') : $user->activeEnrollments()->pluck('cohort_id');

        $sessions = LiveSession::query()
            ->whereIn('cohort_id', $cohortIds)
            ->with(['tutor', 'cohort.course.track'])
            ->upcoming()
            ->limit(50)
            ->get()
            ->filter(fn (LiveSession $session): bool => $profile->showsCourse($session->cohort?->course))
            ->values();

        return view('live.index', ['sessions' => $sessions, 'timezone' => $user->timezone ?: config('app.timezone')]);
    }
}
