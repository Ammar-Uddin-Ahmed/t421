<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function show(Request $request, GamificationService $gamification): JsonResponse
    {
        return response()->json(['data' => [
            ...$gamification->summary($request->user()),
            'daily_goal' => $gamification->dailyGoal($request->user()),
        ]]);
    }

    public function leaderboard(Request $request, GamificationService $gamification): JsonResponse
    {
        $data = $request->validate(['period' => ['nullable', 'in:all,week']]);
        $weekly = ($data['period'] ?? 'all') === 'week';

        return response()->json(['data' => [
            'period' => $weekly ? 'week' : 'all',
            'entries' => $gamification->leaderboard($request->user(), $weekly),
        ]]);
    }
}
