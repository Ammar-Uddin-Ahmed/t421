<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AppProfile;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification): View
    {
        $period = $request->query('period') === 'week' ? 'week' : 'all';

        return view('leaderboard', [
            'period' => $period,
            'entries' => $gamification->leaderboard($request->user(), $period === 'week', app(AppProfile::class)->trackCode()),
            'available' => ! $request->user()->isMinor(),
            'optedIn' => (bool) $request->user()->studentProfile?->show_on_leaderboard,
            'progress' => $gamification->summary($request->user()),
        ]);
    }
}
