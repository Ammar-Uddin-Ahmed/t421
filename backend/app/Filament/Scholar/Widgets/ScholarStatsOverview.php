<?php

namespace App\Filament\Scholar\Widgets;

use App\Filament\Scholar\Resources\ContentReports\ContentReportResource;
use App\Filament\Scholar\Resources\Questions\QuestionResource;
use App\Filament\Scholar\Resources\ReviewQueue\ReviewQueueResource;
use App\Filament\Scholar\ScholarScope;
use App\Filament\Support\ChartPalette;
use App\Models\ContentApproval;
use App\Models\ContentReport;
use App\Models\ScholarQuestion;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/** Key figures for the signed-in scholar, with an 8-week sparkline of their own reviews. */
class ScholarStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $profile = ScholarScope::profile();
        $buckets = ChartPalette::buckets('week', 8);
        $mine = ContentApproval::query()->where('scholar_profile_id', $profile?->id ?? 0);
        $recent = (clone $mine)->where('created_at', '>=', $buckets->first())->get(['id', 'created_at']);
        $answered = ScholarQuestion::query()->where('scholar_profile_id', $profile?->id ?? 0)->where('status', 'answered')->count();

        return [
            Stat::make(__('Waiting for your review'), ScholarScope::waitingForMe()->count())
                ->description(__('Open the review queue'))->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('warning')->url(ReviewQueueResource::getUrl('index')),
            Stat::make(__('Open questions from learners'), ScholarQuestion::query()->where('status', 'open')->count())
                ->description(__(':count answered by you', ['count' => $answered]))->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('primary')->url(QuestionResource::getUrl('index')),
            Stat::make(__('Open error reports'), ContentReport::query()->where('status', 'open')->count())
                ->description(__('Reported by learners'))->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger')->url(ContentReportResource::getUrl('index')),
            Stat::make(__('Your reviews this month'), (clone $mine)->where('created_at', '>=', now()->startOfMonth())->count())
                ->description(__(':count in total', ['count' => (clone $mine)->count()]))->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->chart(ChartPalette::fill($recent, fn (ContentApproval $a): ?Carbon => $a->created_at, null, $buckets, 'week'))
                ->color('success'),
        ];
    }
}
