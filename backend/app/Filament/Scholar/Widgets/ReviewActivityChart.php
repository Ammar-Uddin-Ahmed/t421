<?php

namespace App\Filament\Scholar\Widgets;

use App\Filament\Scholar\ScholarScope;
use App\Filament\Support\ChartPalette;
use App\Models\ContentApproval;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

/** The signed-in scholar's review decisions per week (approve, changes requested, reject), last 12 weeks. */
class ReviewActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        return __('Your review decisions per week');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Last 12 weeks.');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $buckets = ChartPalette::buckets('week', 12);
        $rows = ContentApproval::query()->where('scholar_profile_id', ScholarScope::profile()?->id ?? 0)
            ->where('created_at', '>=', $buckets->first())->get(['id', 'decision', 'created_at']);

        $series = [
            'approve' => [__('Approved'), ChartPalette::TEAL],
            'changes' => [__('Changes requested'), ChartPalette::GOLD],
            'reject' => [__('Rejected'), ChartPalette::GOLD_DEEP],
        ];

        return [
            'datasets' => collect($series)->map(fn (array $meta, string $decision): array => [
                'label' => $meta[0],
                'data' => ChartPalette::fill($rows->where('decision', $decision), fn (ContentApproval $a): ?Carbon => $a->created_at, null, $buckets, 'week'),
                'backgroundColor' => $meta[1],
                'borderRadius' => 6,
                'maxBarThickness' => 28,
                'stack' => 'decisions',
            ])->values()->all(),
            'labels' => $buckets->map(fn (Carbon $date): string => ChartPalette::bucketLabel($date, 'week'))->values()->all(),
        ];
    }

    protected function getOptions(): array
    {
        $options = ChartPalette::axisOptions(__('Week starting'), __('Reviews'), integerTicks: true);
        $options['scales']['x']['stacked'] = true;
        $options['scales']['y']['stacked'] = true;

        return $options;
    }
}
