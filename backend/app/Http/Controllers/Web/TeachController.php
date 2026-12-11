<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Services\CohortProgressReport;
use App\Services\LearningAnalytics;
use App\Services\MissionService;
use App\Services\TeacherRatingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Read-only tutor view of a cohort. Tutors only (admins are not tutors, as in the tutor panel), and only their own cohorts. */
class TeachController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $cohorts = $this->tutorCohorts($request)->with('course')->withCount('activeEnrollments')->orderBy('name')->get();

        if ($cohorts->count() === 1) {
            return redirect()->route('teach.cohort', $cohorts->first());
        }

        return view('teach.index', ['cohorts' => $cohorts]);
    }

    public function cohort(Request $request, Cohort $cohort, CohortProgressReport $report, LearningAnalytics $analytics, MissionService $missions, TeacherRatingService $ratings): View
    {
        abort_unless($request->user()->isTutor() && $cohort->tutor_id === $request->user()->id, 403);

        return view('teach.cohort', [
            'cohort' => $cohort->load('course'),
            'cohorts' => $this->tutorCohorts($request)->orderBy('name')->get(['id', 'name']),
            'report' => $report->forCohort($cohort),
            // F-115 class analytics, F-114 missions (with the class list for teams), F-111 the teacher's own ratings.
            'analytics' => $analytics->forCohort($cohort),
            'missions' => $missions->forCohort($cohort),
            'learners' => $cohort->activeEnrollments()->with('user:id,name')->get()
                ->map(fn ($e): array => ['user_id' => $e->user_id, 'name' => $report->displayName($e->user->name)])->sortBy('name')->values()->all(),
            'ratings' => $ratings->summaryFor($request->user()),
        ]);
    }

    /** @return Builder<Cohort> */
    private function tutorCohorts(Request $request)
    {
        abort_unless($request->user()->isTutor(), 403);

        return Cohort::query()->where('tutor_id', $request->user()->id);
    }
}
