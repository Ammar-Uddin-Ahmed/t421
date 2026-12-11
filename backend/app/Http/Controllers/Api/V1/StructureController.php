<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\PlacementResult;
use App\Services\PlacementService;
use App\Support\ArabicAlphabet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Arabic structure for the apps: alphabet (F-033), placement test (F-034), CEFR course suggestions (F-035). */
class StructureController extends Controller
{
    public function alphabet(): JsonResponse
    {
        return response()->json(['data' => ArabicAlphabet::letters()]);
    }

    public function placement(Request $request, PlacementService $placement): JsonResponse
    {
        $latest = $placement->latest($request->user());

        return response()->json(['data' => [
            'available' => $placement->isAvailable(),
            'questions' => $placement->paper(),
            'latest' => $latest ? $this->result($latest, $placement) : null,
        ]]);
    }

    public function submitPlacement(Request $request, PlacementService $placement): JsonResponse
    {
        $data = $request->validate(['answers' => ['present', 'array'], 'answers.*' => ['nullable', 'integer', 'min:0', 'max:5']]);

        return response()->json(['data' => $this->result($placement->grade($request->user(), $data['answers']), $placement)], 201);
    }

    /** @return array<string, mixed> */
    private function result(PlacementResult $result, PlacementService $placement): array
    {
        return [
            'correct' => $result->correct,
            'total' => $result->total,
            'level' => $result->recommended_level->value,
            'level_label' => $result->recommended_level->label(),
            'per_level' => $result->per_level,
            'taken_at' => $result->taken_at->toIso8601String(),
            'courses' => CourseResource::collection($placement->coursesFor($result->recommended_level))->resolve(),
        ];
    }
}
