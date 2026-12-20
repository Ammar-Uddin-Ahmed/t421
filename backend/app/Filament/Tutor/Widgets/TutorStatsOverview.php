<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\CohortStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LiveSessionStatus;
use App\Filament\Support\ChartPalette;
use App\Filament\Tutor\Pages\Chat;
use App\Filament\Tutor\Resources\Cohorts\CohortResource;
use App\Filament\Tutor\Resources\LiveSessions\LiveSessionResource;
use App\Filament\Tutor\TutorScope;
use App\Models\Enrollment;
use App\Models\LiveSession;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * KPI cards for the signed-in tutor. Every count is limited to the tutor's own cohorts through TutorScope.
 */
class TutorStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $cohorts = TutorScope::cohortQuery()->get(['id', 'status']);
        $cohortIds = $cohorts->pluck('id');
        $activeCohorts = $cohorts->whereIn('status', [CohortStatus::Open, CohortStatus::Full, CohortStatus::Running])->count();

        $learners = Enrollment::query()
            ->whereIn('cohort_id', $cohortIds)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->distinct()
            ->count('user_id');

        $buckets = ChartPalette::buckets('week', 8);
        $newEnrollments = ChartPalette::fill(
            Enrollment::query()->whereIn('cohort_id', $cohortIds)->where('enrolled_at', '>=', $buckets->first())->get(['id', 'enrolled_at']),
            fn (Enrollment $enrollment): ?Carbon => $enrollment->enrolled_at, null, $buckets, 'week',
        );

        $weekStart = now()->startOfWeek();
        $classesThisWeek = TutorScope::liveSessions(LiveSession::query())
            ->where('status', '!=', LiveSessionStatus::Cancelled)
            ->whereBetween('starts_at', [$weekStart, $weekStart->copy()->endOfWeek()])
            ->get(['id', 'starts_at']);
        $perDay = collect(range(0, 6))
            ->map(fn (int $i): int => $classesThisWeek->filter(fn (LiveSession $session): bool => $session->starts_at->isSameDay($weekStart->copy()->addDays($i)))->count())
            ->all();
        $today = $classesThisWeek->filter(fn (LiveSession $session): bool => $session->starts_at->isToday())->count();

        $unread = Chat::unreadTotal();

        return [
            Stat::make(__('My active cohorts'), (string) $activeCohorts)
                ->description(__(':count cohorts in total', ['count' => $cohortIds->count()]))
                ->descriptionIcon(Heroicon::OutlinedRectangleStack)
                ->icon(Heroicon::OutlinedUserGroup)
                ->url(CohortResource::getUrl('index')),
            Stat::make(__('My learners'), (string) $learners)
                ->description(__('New enrollments, last 8 weeks'))
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->icon(Heroicon::OutlinedAcademicCap)
                ->chart($newEnrollments)
                ->chartColor('primary'),
            Stat::make(__('Classes this week'), (string) $classesThisWeek->count())
                ->description(__(':count today', ['count' => $today]))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->icon(Heroicon::OutlinedVideoCamera)
                ->chart($perDay)
                ->chartColor('success')
                ->url(LiveSessionResource::getUrl('index')),
            Stat::make(__('Unread messages'), (string) $unread)
                ->description($unread > 0 ? __('Open the chat to reply') : __('You are all caught up'))
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)
                ->icon(Heroicon::OutlinedInboxStack)
                ->color($unread > 0 ? 'danger' : 'gray')
                ->url(Chat::getUrl()),
        ];
    }

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'md' => 2, 'xl' => 4];
    }
}
