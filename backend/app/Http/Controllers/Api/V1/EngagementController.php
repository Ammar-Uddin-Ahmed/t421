<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\BadgeService;
use App\Services\ClassCompetitionService;
use App\Services\FamilyChallengeService;
use App\Services\GamificationService;
use App\Services\WordMatchGame;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Wave 2 engagement for the apps: badges (F-080), family challenge (F-082), class competitions (F-083), word match (F-086). */
class EngagementController extends Controller
{
    public function badges(Request $request, BadgeService $badges): JsonResponse
    {
        return response()->json(['data' => $badges->forUser($request->user())]);
    }

    public function competitions(Request $request, ClassCompetitionService $competitions): JsonResponse
    {
        $data = $request->validate(['cohort' => ['nullable', 'integer']]);

        return response()->json(['data' => $competitions->forLearner($request->user(), $data['cohort'] ?? null)]);
    }

    public function familyChallenge(Request $request, FamilyChallengeService $family): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::Parent, 403);

        return response()->json(['data' => $family->current($request->user())]);
    }

    public function setFamilyChallenge(Request $request, FamilyChallengeService $family): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::Parent, 403);
        $data = $request->validate(['goal_days' => ['required', 'integer', 'between:1,'.FamilyChallengeService::MAX_GOAL_DAYS]]);
        $family->setGoal($request->user(), (int) $data['goal_days']);

        return response()->json(['data' => $family->current($request->user())]);
    }

    public function game(Request $request, Lesson $lesson, WordMatchGame $game): JsonResponse
    {
        abort_unless($game->canPlay($request->user(), $lesson), 404);

        return response()->json(['data' => $game->round($request->user(), $lesson)]);
    }

    public function playGame(Request $request, Lesson $lesson, WordMatchGame $game, GamificationService $gamification, BadgeService $badges): JsonResponse
    {
        abort_unless($game->canPlay($request->user(), $lesson), 404);
        $data = $request->validate(['answers' => ['present', 'array'], 'answers.*' => ['nullable', 'string', 'max:255']]);

        $result = $game->grade($request->user(), $lesson, $data['answers']);
        $gamification->recordActivity($request->user());

        return response()->json(['data' => $result + ['new_badges' => $badges->sync($request->user())]]);
    }
}
