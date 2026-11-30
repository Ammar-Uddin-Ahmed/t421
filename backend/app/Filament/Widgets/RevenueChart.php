<?php

namespace App\Filament\Widgets;

use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\Refund;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getHeading(): string|Htmlable|null
    {
        return __('Net revenue, last 30 days (SAR)');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $start = now()->subDays(29)->startOfDay();

        $days = collect(range(0, 29))->mapWithKeys(fn (int $offset): array => [$start->copy()->addDays($offset)->toDateString() => 0.0]);

        $paid = Order::query()
            ->whereIn('status', AdminStatsOverview::PAID_STATUSES)
            ->where('paid_at', '>=', $start)
            ->get(['paid_at', 'total'])
            ->groupBy(fn (Order $order): string => $order->paid_at->toDateString())
            ->map(fn ($orders): float => (float) $orders->sum('total'));

        $refunded = Refund::query()
            ->where('status', RefundStatus::Completed)
            ->where('processed_at', '>=', $start)
            ->get(['processed_at', 'amount'])
            ->groupBy(fn (Refund $refund): string => $refund->processed_at->toDateString())
            ->map(fn ($refunds): float => (float) $refunds->sum('amount'));

        $net = $days->map(fn (float $zero, string $day): float => round(($paid[$day] ?? 0) - ($refunded[$day] ?? 0), 2));

        return [
            'datasets' => [
                [
                    'label' => __('Net revenue'),
                    'data' => $net->values()->all(),
                    'backgroundColor' => '#0E5E6F',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $days->keys()->map(fn (string $day): string => Carbon::parse($day)->format('M j'))->all(),
        ];
    }
}
