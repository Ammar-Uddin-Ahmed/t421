<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Services\GamificationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Local-only preview of the dashboard Streak and Daily goal cards with fixture data (nothing is read from or written to the database).
 * `?quiet=1` shows quiet mode, `?goal=done` a reached goal, `?grace=2` two grace days.
 */
class DashboardCardsPreviewController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification): View
    {
        $monday = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY);
        $states = ['done', 'done', 'grace', 'done', 'missed', 'today', 'future'];
        if ($request->query('grace') === '2') {
            $states[4] = 'grace';
        }

        $week = [];
        foreach ($states as $i => $state) {
            $week[] = ['date' => $monday->addDays($i)->toDateString(), 'state' => $state];
        }

        $reached = $request->query('goal') === 'done';

        return view('dev.dashboard-cards', [
            'streakCard' => $gamification->weekCard($week, app()->getLocale()),
            'dailyGoal' => ['target' => 3, 'done' => $reached ? 3 : 2, 'remaining' => $reached ? 0 : 1, 'date' => $monday->toDateString()],
            'streak' => 12,
            'quiet' => $request->boolean('quiet'),
        ]);
    }
}
