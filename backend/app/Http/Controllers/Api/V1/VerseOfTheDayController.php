<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\VerseOfTheDay;
use Illuminate\Http\JsonResponse;

/** The verse of the day for the app asking (board-approved list only); data is null when none is approved. */
class VerseOfTheDayController extends Controller
{
    public function __invoke(VerseOfTheDay $verse): JsonResponse
    {
        return response()->json(['data' => $verse->today()]);
    }
}
