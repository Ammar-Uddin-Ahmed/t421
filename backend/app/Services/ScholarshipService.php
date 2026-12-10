<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Order;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-098 scholarships. Adults only (a child's fees are the parent's account), one open request per course, a short
 * optional reason, an administrator's decision recorded in the audit log, and the award applied to the next order.
 * The whole feature sits behind the scholarships flag (off by default); the routes check it.
 */
class ScholarshipService
{
    public function apply(User $learner, Course $course, ?string $reason): Scholarship
    {
        if ($learner->isMinor()) {
            throw ValidationException::withMessages(['course' => __('Scholarships are for adult learners. A parent can apply from their own account.')]);
        }
        if (bccomp((string) $course->price, '0', 2) <= 0) {
            throw ValidationException::withMessages(['course' => __('This course is free.')]);
        }
        $reason = $reason !== null ? trim($reason) : null;
        if ($reason !== null && mb_strlen($reason) > 600) {
            throw ValidationException::withMessages(['reason' => __('Please keep it under 600 characters.')]);
        }

        return DB::transaction(function () use ($learner, $course, $reason): Scholarship {
            $open = Scholarship::where('user_id', $learner->id)->where('course_id', $course->id)
                ->whereIn('status', Scholarship::OPEN)->lockForUpdate()->exists();
            if ($open) {
                throw ValidationException::withMessages(['course' => __('You already have a scholarship request for this course.')]);
            }

            $scholarship = Scholarship::create(['user_id' => $learner->id, 'course_id' => $course->id, 'reason' => $reason ?: null]);
            AuditLog::record($learner, 'scholarship.applied', $scholarship);

            return $scholarship;
        });
    }

    public function award(Scholarship $scholarship, User $admin, int $percent, ?string $note = null): Scholarship
    {
        $this->assertAdmin($admin);
        $this->assertPending($scholarship);
        if ($percent < 1 || $percent > 100) {
            throw ValidationException::withMessages(['percent' => __('Choose between 1 and 100 percent.')]);
        }

        $scholarship->update(['status' => Scholarship::AWARDED, 'percent' => $percent, 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note]);
        AuditLog::record($admin, 'scholarship.awarded', $scholarship, ['percent' => $percent, 'note' => $note]);

        return $scholarship;
    }

    public function decline(Scholarship $scholarship, User $admin, string $note): Scholarship
    {
        $this->assertAdmin($admin);
        $this->assertPending($scholarship);

        $scholarship->update(['status' => Scholarship::DECLINED, 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note]);
        AuditLog::record($admin, 'scholarship.declined', $scholarship, ['note' => $note]);

        return $scholarship;
    }

    public function withdraw(Scholarship $scholarship, User $learner): Scholarship
    {
        abort_unless($scholarship->user_id === $learner->id, 404);
        if (! in_array($scholarship->status, Scholarship::OPEN, true)) {
            throw ValidationException::withMessages(['scholarship' => __('This request is already closed.')]);
        }

        $scholarship->update(['status' => Scholarship::WITHDRAWN]);
        AuditLog::record($learner, 'scholarship.withdrawn', $scholarship);

        return $scholarship;
    }

    /** The award the learner's next order for this course should use, if any. */
    public function awardFor(User $learner, Course $course): ?Scholarship
    {
        return Scholarship::where('user_id', $learner->id)->where('course_id', $course->id)
            ->where('status', Scholarship::AWARDED)->whereNull('order_id')->latest('decided_at')->first();
    }

    /** Called when an order is paid (or completed at no cost): the award is used up. */
    public function markUsed(Order $order): void
    {
        if ($order->scholarship_id === null) {
            return;
        }
        Scholarship::whereKey($order->scholarship_id)->where('status', Scholarship::AWARDED)
            ->update(['status' => Scholarship::USED, 'order_id' => $order->id]);
    }

    /** Discount for a list price: percent of it, rounded to the halala, never more than the price. */
    public static function discount(string $listPrice, int $percent): string
    {
        $discount = bcdiv(bcmul($listPrice, (string) $percent, 4), '100', 2);

        return bccomp($discount, $listPrice, 2) > 0 ? $listPrice : $discount;
    }

    private function assertAdmin(User $admin): void
    {
        abort_unless($admin->isAdmin(), 403);
    }

    private function assertPending(Scholarship $scholarship): void
    {
        if ($scholarship->status !== Scholarship::PENDING) {
            throw ValidationException::withMessages(['scholarship' => __('This request has already been decided.')]);
        }
    }
}
