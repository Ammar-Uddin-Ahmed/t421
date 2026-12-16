<?php

namespace App\Filament\Scholar\Widgets;

use App\Filament\Scholar\Resources\ContentReports\ContentReportResource;
use App\Filament\Scholar\Resources\Questions\QuestionResource;
use App\Filament\Scholar\Resources\ReviewQueue\ReviewQueueResource;
use App\Filament\Scholar\ScholarScope;
use App\Models\ContentApproval;
use App\Models\ContentReport;
use App\Models\ScholarQuestion;
use Filament\Widgets\Widget;

/**
 * Key figures for the signed-in scholar, with the brand seal holding what waits for their review.
 * Placed by the dashboard header, so it is not discovered as a grid widget.
 */
class ScholarStatsOverview extends Widget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected string $view = 'filament.scholar.widgets.stats';

    /** @return array<string, int|string> */
    protected function getViewData(): array
    {
        $profileId = ScholarScope::profile()?->id ?? 0;
        $mine = ContentApproval::query()->where('scholar_profile_id', $profileId);

        return [
            'waiting' => ScholarScope::waitingForMe()->count(),
            'questions' => ScholarQuestion::query()->where('status', 'open')->count(),
            'answered' => ScholarQuestion::query()->where('scholar_profile_id', $profileId)->where('status', 'answered')->count(),
            'reports' => ContentReport::query()->where('status', 'open')->count(),
            'month' => (clone $mine)->where('created_at', '>=', now()->startOfMonth())->count(),
            'total' => (clone $mine)->count(),
            'queueUrl' => ReviewQueueResource::getUrl('index'),
            'questionsUrl' => QuestionResource::getUrl('index'),
            'reportsUrl' => ContentReportResource::getUrl('index'),
        ];
    }
}
