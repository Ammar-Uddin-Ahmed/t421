<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\EnrollmentStatus;
use App\Filament\Tutor\Pages\Chat;
use App\Filament\Tutor\Resources\Cohorts\CohortResource;
use App\Filament\Tutor\TutorScope;
use App\Models\Enrollment;
use App\Models\LiveSession;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TutorStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $cohortIds = TutorScope::cohortQuery()->pluck('id');

        $students = Enrollment::query()
            ->whereIn('cohort_id', $cohortIds)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->distinct()
            ->count('user_id');

        $sessionsToday = TutorScope::liveSessions(LiveSession::query())
            ->whereBetween('starts_at', [now()->startOfDay(), now()->endOfDay()])
            ->count();

        $unread = Chat::unreadTotal();

        return [
            Stat::make(__('My cohorts'), (string) $cohortIds->count())
                ->icon(Heroicon::OutlinedUserGroup)
                ->url(CohortResource::getUrl('index')),
            Stat::make(__('My students'), (string) $students)
                ->icon(Heroicon::OutlinedAcademicCap),
            Stat::make(__('Sessions today'), (string) $sessionsToday)
                ->icon(Heroicon::OutlinedVideoCamera)
                ->color('primary'),
            Stat::make(__('Unread messages'), (string) $unread)
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color($unread > 0 ? 'danger' : 'gray')
                ->url(Chat::getUrl()),
        ];
    }

    protected function getColumns(): int
    {
        return 4;
    }
}
