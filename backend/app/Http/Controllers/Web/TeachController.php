<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Services\CohortProgressReport;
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

    public function cohort(Request $request, Cohort $cohort, CohortProgressReport $report): View
    {
        abort_unless($request->user()->isTutor() && $cohort->tutor_id === $request->user()->id, 403);

        return view('teach.cohort', [
            'cohort' => $cohort->load('course'),
            'cohorts' => $this->tutorCohorts($request)->orderBy('name')->get(['id', 'name']),
            'report' => $report->forCohort($cohort),
        ]);
    }

    /** @return Builder<Cohort> */
    private function tutorCohorts(Request $request)
    {
        abort_unless($request->user()->isTutor(), 403);

        return Cohort::query()->where('tutor_id', $request->user()->id);
    }
}
