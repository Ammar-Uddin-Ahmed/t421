<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\BadgeService;
use App\Services\FamilyChallengeService;
use App\Services\GamificationService;
use App\Services\WordMatchGame;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Wave 2 engagement on the websites: badges (F-080), family challenge (F-082) and the word-match game (F-086). */
class EngagementController extends Controller
{
    public function badges(Request $request, BadgeService $badges): View
    {
        return view('badges', ['badges' => $badges->forUser($request->user())]);
    }

    public function setFamilyChallenge(Request $request, FamilyChallengeService $family): RedirectResponse
    {
        $data = $request->validate(['goal_days' => ['required', 'integer', 'between:1,'.FamilyChallengeService::MAX_GOAL_DAYS]]);
        $family->setGoal($request->user(), (int) $data['goal_days']);

        return redirect()->route('parent.home')->with('status', __('Family goal saved for this week.'));
    }

    public function game(Request $request, Enrollment $enrollment, Lesson $lesson, WordMatchGame $game): View
    {
        $this->authorizeLesson($request, $enrollment, $lesson, $game);

        return view('learn.game', [
            'enrollment' => $enrollment,
            'lesson' => $lesson,
            'round' => $game->round($request->user(), $lesson),
            'result' => session('game_result'),
        ]);
    }

    public function playGame(Request $request, Enrollment $enrollment, Lesson $lesson, WordMatchGame $game, GamificationService $gamification, BadgeService $badges): RedirectResponse
    {
        $this->authorizeLesson($request, $enrollment, $lesson, $game);
        $data = $request->validate(['answers' => ['present', 'array'], 'answers.*' => ['nullable', 'string', 'max:255']]);

        $result = $game->grade($request->user(), $lesson, $data['answers']);
        $gamification->recordActivity($request->user());
        $badges->sync($request->user());

        return redirect()->route('learn.game', [$enrollment, $lesson])->with('game_result', $result);
    }

    private function authorizeLesson(Request $request, Enrollment $enrollment, Lesson $lesson, WordMatchGame $game): void
    {
        abort_unless($enrollment->user_id === $request->user()->id, 403);
        abort_unless($lesson->module->course_id === $enrollment->course_id && $game->canPlay($request->user(), $lesson), 404);
    }
}
