<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\MissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-114 missions for the learner's classes and family: shared totals and the learner's own part only. */
class MissionController extends Controller
{
    public function __invoke(Request $request, MissionService $missions): JsonResponse
    {
        return response()->json(['data' => $missions->forLearner($request->user())]);
    }
}
