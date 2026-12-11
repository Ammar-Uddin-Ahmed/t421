<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TeacherRating;
use App\Services\TeacherRatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-111 learner ratings of teachers and scholars, and a teacher's own summary. */
class RatingController extends Controller
{
    public function pending(Request $request, TeacherRatingService $ratings): JsonResponse
    {
        return response()->json(['data' => $ratings->pending($request->user()), 'meta' => ['comments_allowed' => ! $request->user()->isMinor()]]);
    }

    public function store(Request $request, TeacherRatingService $ratings): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(TeacherRating::SUBJECTS)],
            'subject_id' => ['required', 'integer'],
            'stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.TeacherRatingService::COMMENT_MAX],
        ]);

        $rating = $ratings->rate($request->user(), $data['subject_type'], (int) $data['subject_id'], (int) $data['stars'], $data['comment'] ?? null);

        return response()->json(['data' => ['id' => $rating->id, 'stars' => $rating->stars, 'status' => $rating->status]], 201);
    }

    /** A teacher's or scholar's own ratings: averages and approved comments, without learner names. */
    public function mine(Request $request, TeacherRatingService $ratings): JsonResponse
    {
        abort_unless($request->user()->isTutor() || $request->user()->isScholar(), 403);

        return response()->json(['data' => $ratings->summaryFor($request->user())]);
    }
}
