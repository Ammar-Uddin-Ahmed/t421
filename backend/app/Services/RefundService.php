<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public function __construct(
        private PaymentGatewayManager $gateways,
        private InvoiceService $invoices,
        private EnrollmentService $enrollments,
    ) {}

    /**
     * Refund (part of) a paid order through the original gateway and issue a credit note.
     *
     * @throws ValidationException
     */
    public function refund(Order $order, string $amount, ?string $reason, User $processedBy): Refund
    {
        $payment = $order->capturedPayment()->first();

        if (! $order->isPaid() || ! $payment) {
            throw ValidationException::withMessages(['amount' => __('Only paid orders can be refunded.')]);
        }

        if (bccomp($amount, '0', 2) <= 0 || bccomp($amount, $order->refundableAmount(), 2) > 0) {
            throw ValidationException::withMessages(['amount' => __('Refund amount must be between 0.01 and :max.', ['max' => $order->refundableAmount()])]);
        }

        $refund = Refund::create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => RefundStatus::Processing,
            'processed_by' => $processedBy->id,
        ]);

        $result = $this->gateways->driver($payment->gateway)->refund($payment, $amount, $reason);

        if (! $result->successful) {
            $refund->update(['status' => RefundStatus::Failed, 'processed_at' => now()]);

            throw ValidationException::withMessages(['amount' => __('The payment gateway rejected the refund: :msg', ['msg' => $result->message ?? 'unknown error'])]);
        }

        DB::transaction(function () use ($order, $payment, $refund, $amount, $result): void {
            $refund->update([
                'status' => RefundStatus::Completed,
                'gateway_reference' => $result->reference,
                'processed_at' => now(),
            ]);

            $refunded = bcadd((string) $order->refunded_amount, $amount, 2);
            $isFull = bccomp($refunded, (string) $order->total, 2) >= 0;

            $order->update([
                'refunded_amount' => $refunded,
                'status' => $isFull ? OrderStatus::Refunded : OrderStatus::PartiallyRefunded,
            ]);

            if ($isFull) {
                $payment->update(['status' => PaymentStatus::Refunded]);
                $this->enrollments->cancelForOrder($order, EnrollmentStatus::Refunded);
            }

            $this->invoices->issueCreditNote($refund);
        });

        return $refund->refresh();
    }
}
