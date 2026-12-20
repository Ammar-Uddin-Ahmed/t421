<?php

namespace App\Filament\Resources\TeacherRatings\Widgets;

use App\Services\TeacherRatingService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** F-111: average stars per teacher (hidden ratings left out), with how many comments wait for moderation. */
class TeacherAverages extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return app(TeacherRatingService::class)->leaderboardForAdmins()->take(8)
            ->map(fn (object $row): Stat => Stat::make($row->name, __(':avg of 5', ['avg' => $row->average]))
                ->description(trans_choice(':count rating|:count ratings', (int) $row->ratings).' · '.__(':n waiting', ['n' => (int) $row->pending])))
            ->values()->all();
    }
}
