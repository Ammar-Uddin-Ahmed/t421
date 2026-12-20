<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Institution;
use App\Services\AcademicStructureService;
use App\Services\InstitutionService;
use App\Services\LearningAnalytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * F-115 analytics for the four dashboards: the learner's own progress, a parent's child (F-071), a teacher's class and
 * an institution (with its academic structure, F-112). Built from platform data only; no tracking SDK (F-090).
 */
class AnalyticsController extends Controller
{
    public function me(Request $request, LearningAnalytics $analytics): JsonResponse
    {
        return response()->json(['data' => $analytics->forLearner($request->user(), $this->days($request))]);
    }

    public function child(Request $request, ChildProfile $child, LearningAnalytics $analytics): JsonResponse
    {
        Gate::authorize('view', $child);

        return response()->json(['data' => $analytics->forChild($child, $this->days($request))]);
    }

    public function cohort(Request $request, Cohort $cohort, LearningAnalytics $analytics): JsonResponse
    {
        abort_unless($request->user()->isTutor() && $cohort->tutor_id === $request->user()->id, 403);

        return response()->json(['data' => ['cohort' => ['id' => $cohort->id, 'name' => $cohort->name], ...$analytics->forCohort($cohort, $this->days($request))]]);
    }

    public function institution(Request $request, Institution $institution, InstitutionService $institutions, LearningAnalytics $analytics, AcademicStructureService $structure): JsonResponse
    {
        abort_unless($institutions->canView($request->user(), $institution), 403);

        return response()->json(['data' => [
            'analytics' => $analytics->forInstitution($institution, $this->days($request)),
            'structure' => $structure->overview($institution),
        ]]);
    }

    private function days(Request $request): int
    {
        $request->validate(['days' => ['nullable', 'integer', 'in:7,30,90']]);

        return (int) $request->query('days', (string) LearningAnalytics::DEFAULT_DAYS);
    }
}
