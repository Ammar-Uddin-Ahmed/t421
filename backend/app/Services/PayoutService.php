<?php

namespace App\Services;

use App\Enums\PayoutStatus;
use App\Enums\UserRole;
use App\Models\TutorPayout;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutor payouts ledger, TEST MODE (no money moves). For a month: each tutor's course revenue excluding VAT from orders paid
 * that month in their cohorts, minus the VAT-exclusive part of refunds completed that month, times the configured share.
 * Pending rows are recalculated when generated again; approved and paid rows are never changed.
 */
class PayoutService
{
    /** @return list<TutorPayout> */
    public function generate(string $period): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw ValidationException::withMessages(['period' => __('Use the format YYYY-MM.')]);
        }

        $from = CarbonImmutable::parse($period.'-01')->startOfMonth();
        $to = $from->endOfMonth();
        $share = (float) config('lisan.payouts.tutor_share_percent');

        $sales = DB::table('orders')->join('cohorts', 'cohorts.id', '=', 'orders.cohort_id')
            ->whereNotNull('orders.paid_at')->whereBetween('orders.paid_at', [$from, $to])
            ->groupBy('cohorts.tutor_id')
            ->selectRaw('cohorts.tutor_id as tutor_id, SUM(orders.subtotal) as revenue, COUNT(*) as orders_count')
            ->get()->keyBy('tutor_id');

        $refunds = DB::table('refunds')->join('orders', 'orders.id', '=', 'refunds.order_id')->join('cohorts', 'cohorts.id', '=', 'orders.cohort_id')
            ->where('refunds.status', 'completed')->whereBetween('refunds.processed_at', [$from, $to])
            ->groupBy('cohorts.tutor_id')
            ->selectRaw('cohorts.tutor_id as tutor_id, SUM(refunds.amount * 100 / (100 + orders.vat_rate)) as refunded')
            ->pluck('refunded', 'tutor_id');

        $payouts = [];
        foreach ($sales->keys()->merge($refunds->keys())->unique() as $tutorId) {
            $existing = TutorPayout::query()->where('tutor_id', $tutorId)->where('period', $period)->first();
            if ($existing && $existing->status !== PayoutStatus::Pending) {
                $payouts[] = $existing;

                continue;
            }

            $gross = round((float) ($sales[$tutorId]->revenue ?? 0) - (float) ($refunds[$tutorId] ?? 0), 2);
            $payouts[] = TutorPayout::query()->updateOrCreate(['tutor_id' => $tutorId, 'period' => $period], [
                'gross' => $gross,
                'share_percent' => $share,
                'amount' => round($gross * $share / 100, 2),
                'currency' => config('lisan.currency'),
                'orders_count' => (int) ($sales[$tutorId]->orders_count ?? 0),
                'status' => PayoutStatus::Pending,
                'mode' => 'test',
            ]);
        }

        return $payouts;
    }

    public function approve(TutorPayout $payout, User $admin): TutorPayout
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        if ($payout->status !== PayoutStatus::Pending) {
            throw ValidationException::withMessages(['status' => __('Only a pending payout can be approved.')]);
        }
        $payout->update(['status' => PayoutStatus::Approved, 'approved_by' => $admin->id, 'approved_at' => now()]);

        return $payout;
    }

    /** Test mode: records a test reference; nothing is sent to a bank. */
    public function markPaid(TutorPayout $payout, User $admin): TutorPayout
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        if ($payout->status !== PayoutStatus::Approved) {
            throw ValidationException::withMessages(['status' => __('Approve the payout before marking it paid.')]);
        }
        $payout->update(['status' => PayoutStatus::Paid, 'paid_at' => now(), 'reference' => 'TEST-'.$payout->period.'-'.$payout->id]);

        return $payout;
    }
}
