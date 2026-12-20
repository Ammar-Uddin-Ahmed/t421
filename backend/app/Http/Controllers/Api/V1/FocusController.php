<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\WeakSpotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-064 focus areas for the apps: the lessons the learner finds hardest and why. */
class FocusController extends Controller
{
    public function __invoke(Request $request, WeakSpotService $weakSpots): JsonResponse
    {
        return response()->json(['data' => $weakSpots->forUser($request->user())]);
    }
}
