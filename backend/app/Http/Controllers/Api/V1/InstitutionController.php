<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Services\InstitutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-072 institution portal for the apps: the institutions this user is staff of, with their cohorts' progress. */
class InstitutionController extends Controller
{
    public function __invoke(Request $request, InstitutionService $institutions): JsonResponse
    {
        return response()->json(['data' => $institutions->forUser($request->user())->map(fn (Institution $institution): array => [
            'id' => $institution->id,
            'name' => $institution->tr('name'),
            'country' => $institution->country,
            'curriculum_board' => $institution->boardLabel(),
            ...$institutions->report($institution),
        ])->values()]);
    }
}
