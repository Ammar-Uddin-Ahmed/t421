<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ReviewItem;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-040 spaced repetition for the apps: today's review session and grading a card. */
class ReviewController extends Controller
{
    public function index(Request $request, ReviewService $reviews): JsonResponse
    {
        return response()->json(['data' => $reviews->session($request->user())]);
    }

    public function grade(Request $request, ReviewItem $item, ReviewService $reviews): JsonResponse
    {
        $data = $request->validate(['grade' => ['required', Rule::in(array_keys(ReviewService::GRADES))]]);
        $item = $reviews->grade($request->user(), $item, $data['grade']);

        return response()->json(['data' => ['id' => $item->id, 'due_on' => $item->due_on->toDateString(), 'interval_days' => $item->interval_days]]);
    }
}
