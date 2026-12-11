<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Institution;
use App\Services\AcademicStructureService;
use App\Services\InstitutionService;
use App\Services\LearningAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** F-115 the learner's own progress page, and F-112 the institution's end-of-year progression page. */
class AnalyticsController extends Controller
{
    public function me(Request $request, LearningAnalytics $analytics): View
    {
        $request->validate(['days' => ['nullable', 'integer', 'in:7,30,90']]);
        $days = (int) $request->query('days', (string) LearningAnalytics::DEFAULT_DAYS);

        return view('progress', ['a' => $analytics->forLearner($request->user(), $days), 'days' => $days]);
    }

    public function year(Request $request, Institution $institution, AcademicYear $year, InstitutionService $institutions, AcademicStructureService $structure): View
    {
        $this->authorizeYear($request, $institution, $year, $institutions);

        return view('institution-year', ['institution' => $institution, 'year' => $year, 'candidates' => $structure->candidates($year)]);
    }

    public function decide(Request $request, Institution $institution, AcademicYear $year, InstitutionService $institutions, AcademicStructureService $structure): RedirectResponse
    {
        $this->authorizeYear($request, $institution, $year, $institutions);
        $data = $request->validate(['decisions' => ['required', 'array'], 'decisions.*' => ['required', 'string']]);

        $saved = $structure->recordDecisions($request->user(), $year, $data['decisions']);

        return redirect()->route('institution.year', [$institution, $year])->with('status', trans_choice(':count decision saved.|:count decisions saved.', $saved));
    }

    private function authorizeYear(Request $request, Institution $institution, AcademicYear $year, InstitutionService $institutions): void
    {
        abort_unless($institutions->canView($request->user(), $institution), 403);
        abort_unless($year->institution_id === $institution->id, 404);
    }
}
