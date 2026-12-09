<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ChartPalette;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

/**
 * New adult learner accounts per week. Child learners are excluded; child profiles are not user accounts.
 */
class SignupsChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    protected ?string $maxHeight = '300px';

    private const WEEKS = 12;

    public function getHeading(): string|Htmlable|null
    {
        return __('New learners per week');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Adult learner sign-ups, last 12 weeks.');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $buckets = ChartPalette::buckets('week', self::WEEKS);

        $signups = AdminStatsOverview::adultLearners()
            ->where('created_at', '>=', $buckets->first())
            ->get(['id', 'created_at']);

        return [
            'datasets' => [
                [
                    'label' => __('New learners'),
                    'data' => ChartPalette::fill($signups, fn (User $user): ?Carbon => $user->created_at, null, $buckets, 'week'),
                    'backgroundColor' => ChartPalette::TEAL,
                    'hoverBackgroundColor' => ChartPalette::GOLD,
                    'borderRadius' => 6,
                    'maxBarThickness' => 28,
                ],
            ],
            'labels' => $buckets->map(fn (Carbon $date): string => ChartPalette::bucketLabel($date, 'week'))->values()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ChartPalette::axisOptions(__('Week starting'), __('Learners'), integerTicks: true, legend: false);
    }
}
