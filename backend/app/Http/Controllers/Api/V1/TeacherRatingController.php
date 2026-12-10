<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TeacherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** An adult learner rates a teacher of one of their groups (F-062). Stars only. */
class TeacherRatingController extends Controller
{
    public function store(Request $request, User $tutor, TeacherService $teachers): JsonResponse
    {
        $data = $request->validate(['stars' => ['required', 'integer', 'between:1,5']]);
        $rating = $teachers->rate($request->user(), $tutor, (int) $data['stars']);

        return response()->json(['data' => ['stars' => $rating->stars, ...TeacherService::trust($tutor)]]);
    }
}
