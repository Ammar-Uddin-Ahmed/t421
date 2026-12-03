<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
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
            'entries' => $gamification->leaderboard($request->user(), $period === 'week'),
            'progress' => $gamification->summary($request->user()),
        ]);
    }
}
