<?php

namespace App\Filament\Widgets;

use App\Enums\RefundStatus;
use App\Filament\Support\ChartPalette;
use App\Models\Order;
use App\Models\Refund;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

/**
 * Gross and net (after completed refunds) revenue over a selectable period.
 */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '300px';

    public ?string $filter = '30d';

    /** @var array<string, array{0: 'day'|'week'|'month', 1: int}> */
    private const PERIODS = ['30d' => ['day', 30], '12w' => ['week', 12], '12m' => ['month', 12]];

    public function getHeading(): string|Htmlable|null
    {
        return __('Revenue (SAR)');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Paid orders, before and after refunds.');
    }

    protected function getFilters(): ?array
    {
        return [
            '30d' => __('Last 30 days'),
            '12w' => __('Last 12 weeks'),
            '12m' => __('Last 12 months'),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        [$unit, $count] = self::PERIODS[$this->filter] ?? self::PERIODS['30d'];
        $buckets = ChartPalette::buckets($unit, $count);
        $start = $buckets->first();

        $paid = Order::query()
            ->whereIn('status', AdminStatsOverview::PAID_STATUSES)
            ->where('paid_at', '>=', $start)
            ->get(['paid_at', 'total']);

        $refunds = Refund::query()
            ->where('status', RefundStatus::Completed)
            ->where('processed_at', '>=', $start)
            ->get(['processed_at', 'amount']);

        $gross = ChartPalette::fill($paid, fn (Order $order): ?Carbon => $order->paid_at, fn (Order $order): float => (float) $order->total, $buckets, $unit);
        $refunded = ChartPalette::fill($refunds, fn (Refund $refund): ?Carbon => $refund->processed_at, fn (Refund $refund): float => (float) $refund->amount, $buckets, $unit);
        $net = array_map(fn (float $g, float $r): float => round($g - $r, 2), $gross, $refunded);

        return [
            'datasets' => [
                [
                    'label' => __('Net revenue'),
                    'data' => $net,
                    'borderColor' => ChartPalette::TEAL,
                    'backgroundColor' => ChartPalette::alpha(ChartPalette::TEAL, 0.12),
                    'pointBackgroundColor' => ChartPalette::TEAL,
                    'fill' => 'origin',
                    'tension' => 0.35,
                    'borderWidth' => 2.5,
                    'pointRadius' => $count > 12 ? 0 : 3,
                    'pointHoverRadius' => 5,
                ],
                [
                    'label' => __('Gross revenue'),
                    'data' => $gross,
                    'borderColor' => ChartPalette::GOLD,
                    'backgroundColor' => ChartPalette::GOLD,
                    'pointBackgroundColor' => ChartPalette::GOLD,
                    'borderDash' => [6, 4],
                    'fill' => false,
                    'tension' => 0.35,
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 4,
                ],
            ],
            'labels' => $buckets->map(fn (Carbon $date): string => ChartPalette::bucketLabel($date, $unit))->values()->all(),
        ];
    }

    protected function getOptions(): array
    {
        $unit = (self::PERIODS[$this->filter] ?? self::PERIODS['30d'])[0];

        return ChartPalette::axisOptions(
            match ($unit) {
                'day' => __('Day'),
                'week' => __('Week starting'),
                'month' => __('Month'),
            },
            __('Amount (SAR)'),
        );
    }
}
