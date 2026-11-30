<?php

namespace App\Filament\Widgets;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class AdminStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    /** Order statuses that represent money actually received at some point. */
    public const PAID_STATUSES = [OrderStatus::Paid, OrderStatus::PartiallyRefunded, OrderStatus::Refunded];

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();

        $grossThisMonth = (float) Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->where('paid_at', '>=', $monthStart)
            ->sum('total');

        $refundsThisMonth = (float) Refund::query()
            ->where('status', RefundStatus::Completed)
            ->where('processed_at', '>=', $monthStart)
            ->sum('amount');

        $paidOrders = Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->where('paid_at', '>=', $monthStart)
            ->count();

        $activeEnrollments = Enrollment::query()->where('status', EnrollmentStatus::Active)->count();

        $activeLearners = Enrollment::query()
            ->where('status', EnrollmentStatus::Active)
            ->distinct()
            ->count('user_id');

        // A refunded payment was captured first, so it counts as a successful capture.
        $captured = Payment::query()->whereIn('status', [PaymentStatus::Captured, PaymentStatus::Refunded])->count();
        $failed = Payment::query()->where('status', PaymentStatus::Failed)->count();
        $successRate = ($captured + $failed) > 0 ? round($captured / ($captured + $failed) * 100, 1) : null;

        return [
            Stat::make(__('Revenue this month'), 'SAR '.Number::format($grossThisMonth - $refundsThisMonth, 2))
                ->description(__('Gross SAR :gross · refunds SAR :refunds', [
                    'gross' => Number::format($grossThisMonth, 2),
                    'refunds' => Number::format($refundsThisMonth, 2),
                ]))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make(__('Paid orders this month'), Number::format($paidOrders))
                ->icon(Heroicon::OutlinedShoppingCart)
                ->color('primary'),
            Stat::make(__('Active enrollments'), Number::format($activeEnrollments))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('info'),
            Stat::make(__('Active learners'), Number::format($activeLearners))
                ->icon(Heroicon::OutlinedUsers)
                ->color('info'),
            Stat::make(__('Payment success rate'), $successRate === null ? '—' : $successRate.'%')
                ->description(__(':captured captured · :failed failed', ['captured' => $captured, 'failed' => $failed]))
                ->color($successRate === null || $successRate >= 90 ? 'success' : 'warning'),
        ];
    }

    protected function getColumns(): int
    {
        return 5;
    }
}
