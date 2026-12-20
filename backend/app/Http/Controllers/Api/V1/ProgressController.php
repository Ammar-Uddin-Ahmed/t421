<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AppProfile;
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

        $user = $request->user();

        return response()->json(['data' => [
            'period' => $weekly ? 'week' : 'all',
            'entries' => $gamification->leaderboard($user, $weekly, app(AppProfile::class)->trackCode()),
            // F-081: listing is opt-in; child accounts have no leaderboard.
            'available' => ! $user->isMinor(),
            'opted_in' => (bool) $user->studentProfile?->show_on_leaderboard,
        ]]);
    }
}
