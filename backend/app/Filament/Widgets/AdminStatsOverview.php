<?php

namespace App\Filament\Widgets;

use App\Enums\CohortStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LiveSessionStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Filament\Support\ChartPalette;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\LiveSession;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * KPI cards with 8-week sparklines. Learner counts are adults only (child learner profiles are excluded).
 */
class AdminStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    /** Order statuses that represent money actually received at some point. */
    public const PAID_STATUSES = [OrderStatus::Paid, OrderStatus::PartiallyRefunded, OrderStatus::Refunded];

    private const SPARK_WEEKS = 8;

    protected function getHeading(): ?string
    {
        return __('Key figures');
    }

    protected function getDescription(): ?string
    {
        return __('This month compared with the same days last month. Sparklines show the last 8 weeks.');
    }

    protected function getStats(): array
    {
        $thisMonth = now()->startOfMonth();
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthToDate = now()->subMonthNoOverflow();
        $buckets = ChartPalette::buckets('week', self::SPARK_WEEKS);
        $sparkStart = $buckets->first();

        // Revenue (net of completed refunds).
        $netThisMonth = $this->netRevenue($thisMonth, now());
        $netLastMonth = $this->netRevenue($lastMonth, $lastMonthToDate);
        $paidRows = Order::query()->whereIn('status', self::PAID_STATUSES)->where('paid_at', '>=', $sparkStart)->get(['paid_at', 'total']);
        $refundRows = Refund::query()->where('status', RefundStatus::Completed)->where('processed_at', '>=', $sparkStart)->get(['processed_at', 'amount']);
        $grossSpark = ChartPalette::fill($paidRows, fn (Order $o): ?Carbon => $o->paid_at, fn (Order $o): float => (float) $o->total, $buckets, 'week');
        $refundSpark = ChartPalette::fill($refundRows, fn (Refund $r): ?Carbon => $r->processed_at, fn (Refund $r): float => (float) $r->amount, $buckets, 'week');
        $revenueSpark = array_map(fn (float $gross, float $refund): float => round($gross - $refund, 2), $grossSpark, $refundSpark);

        // Paid orders.
        $ordersThisMonth = $this->paidOrders()->whereBetween('paid_at', [$thisMonth, now()])->count();
        $ordersLastMonth = $this->paidOrders()->whereBetween('paid_at', [$lastMonth, $lastMonthToDate])->count();
        $ordersSpark = ChartPalette::fill($paidRows, fn (Order $o): ?Carbon => $o->paid_at, null, $buckets, 'week');

        // New adult learners.
        $learnersThisMonth = static::adultLearners()->whereBetween('created_at', [$thisMonth, now()])->count();
        $learnersLastMonth = static::adultLearners()->whereBetween('created_at', [$lastMonth, $lastMonthToDate])->count();
        $learnersSpark = ChartPalette::fill(static::adultLearners()->where('created_at', '>=', $sparkStart)->get(['id', 'created_at']), fn (User $u): ?Carbon => $u->created_at, null, $buckets, 'week');

        // Enrolments.
        $activeEnrollments = Enrollment::query()->where('status', EnrollmentStatus::Active)->count();
        $activeLearners = Enrollment::query()->where('status', EnrollmentStatus::Active)->distinct()->count('user_id');
        $enrollmentSpark = ChartPalette::fill(
            Enrollment::query()->where('enrolled_at', '>=', $sparkStart)->get(['id', 'enrolled_at']),
            fn (Enrollment $e): ?Carbon => $e->enrolled_at, null, $buckets, 'week',
        );

        // Cohorts.
        $activeCohorts = Cohort::query()->whereIn('status', [CohortStatus::Open, CohortStatus::Full, CohortStatus::Running])->count();
        $runningCohorts = Cohort::query()->where('status', CohortStatus::Running)->count();

        // Live classes in the next 7 days (sparkline: per day).
        $days = collect(range(0, 6))->map(fn (int $i): Carbon => now()->startOfDay()->addDays($i));
        $upcoming = LiveSession::query()
            ->where('status', LiveSessionStatus::Scheduled)
            ->whereBetween('starts_at', [now(), now()->addDays(7)])
            ->get(['id', 'starts_at']);
        $liveNow = LiveSession::query()->where('status', LiveSessionStatus::Live)->count();
        $upcomingSpark = $days->map(fn (Carbon $day): int => $upcoming->filter(fn (LiveSession $s): bool => $s->starts_at->isSameDay($day))->count())->all();

        return [
            $this->trendStat(__('Net revenue this month'), 'SAR '.Number::format($netThisMonth, 2), $netThisMonth, $netLastMonth)
                ->icon(Heroicon::OutlinedBanknotes)
                ->chart($revenueSpark),
            $this->trendStat(__('Paid orders this month'), Number::format($ordersThisMonth), $ordersThisMonth, $ordersLastMonth)
                ->icon(Heroicon::OutlinedShoppingCart)
                ->chart($ordersSpark),
            $this->trendStat(__('New learners this month'), Number::format($learnersThisMonth), $learnersThisMonth, $learnersLastMonth)
                ->icon(Heroicon::OutlinedUserPlus)
                ->chart($learnersSpark),
            Stat::make(__('Active enrollments'), Number::format($activeEnrollments))
                ->description(__(':count learners enrolled', ['count' => Number::format($activeLearners)]))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->icon(Heroicon::OutlinedAcademicCap)
                ->chart($enrollmentSpark)
                ->chartColor('primary')
                ->color('primary'),
            Stat::make(__('Active cohorts'), Number::format($activeCohorts))
                ->description(__(':count running now', ['count' => $runningCohorts]))
                ->descriptionIcon(Heroicon::OutlinedPlayCircle)
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('gray'),
            Stat::make(__('Live classes, next 7 days'), Number::format($upcoming->count()))
                ->description($liveNow > 0 ? __(':count live now', ['count' => $liveNow]) : __('None live right now'))
                ->descriptionIcon(Heroicon::OutlinedVideoCamera)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->chart($upcomingSpark)
                ->chartColor('success')
                ->color($liveNow > 0 ? 'success' : 'gray'),
        ];
    }

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }

    /**
     * Student accounts that are not child learners. Child profiles (ChildProfile) are not users and never appear here.
     *
     * @return Builder<User>
     */
    public static function adultLearners(): Builder
    {
        return User::query()
            ->where('role', UserRole::Student)
            ->whereDoesntHave('studentProfile', fn (Builder $profile) => $profile->where('learner_type', 'child'));
    }

    /** @return Builder<Order> */
    private function paidOrders(): Builder
    {
        return Order::query()->whereIn('status', self::PAID_STATUSES);
    }

    private function netRevenue(Carbon $from, Carbon $to): float
    {
        $gross = (float) $this->paidOrders()->whereBetween('paid_at', [$from, $to])->sum('total');
        $refunds = (float) Refund::query()->where('status', RefundStatus::Completed)->whereBetween('processed_at', [$from, $to])->sum('amount');

        return $gross - $refunds;
    }

    private function trendStat(string $label, string $value, float $current, float $previous): Stat
    {
        $stat = Stat::make($label, $value);

        if ($previous == 0.0) {
            return $stat
                ->description($current > 0 ? __('New this month') : __('No change vs last month'))
                ->descriptionIcon(Heroicon::OutlinedMinus)
                ->chartColor('primary')
                ->color('gray');
        }

        $change = round(($current - $previous) / abs($previous) * 100, 1);
        $up = $change >= 0;

        return $stat
            ->description(__(':change% vs last month', ['change' => ($up ? '+' : '').Number::format($change, 1)]))
            ->descriptionIcon($up ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->chartColor($up ? 'success' : 'danger')
            ->color($up ? 'success' : 'danger');
    }
}
