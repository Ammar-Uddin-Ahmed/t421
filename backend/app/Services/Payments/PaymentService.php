<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\InvoiceService;
use App\Services\KidsHandoverService;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\PrerequisiteService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Checkout orchestration: order -> payment -> hosted checkout -> notification -> paid -> enrollment -> invoice.
 */
class PaymentService
{
    public function __construct(
        private PaymentGatewayManager $gateways,
        private EnrollmentService $enrollments,
        private InvoiceService $invoices,
    ) {}

    /**
     * Create (or reuse) a pending order for the learner and cohort. With a child profile, the buyer is the parent and
     * the seat goes to the child's learner account (created the first time; needs active consent).
     *
     * @throws ValidationException
     */
    public function createOrder(User $user, Cohort $cohort, ?ChildProfile $child = null): Order
    {
        $cohort->loadMissing('course');
        $buyer = $user;
        if ($child !== null) {
            $user = app(KidsHandoverService::class)->learnerFor($buyer, $child);
        }

        if ($user->isEnrolledIn($cohort)) {
            throw ValidationException::withMessages(['cohort_id' => __('You are already enrolled in this cohort.')]);
        }

        if (! $cohort->admits($user)) {
            throw ValidationException::withMessages(['cohort_id' => $user->studentProfile?->gender === null
                ? __('This group is for :audience. Set your gender in your account to join it.', ['audience' => $cohort->audience->label()])
                : __('This group is for :audience.', ['audience' => $cohort->audience->label()])]);
        }

        if (! $cohort->isEnrollable()) {
            throw ValidationException::withMessages(['cohort_id' => __('This cohort is not open for enrollment.')]);
        }

        // F-113: courses this one builds on must be completed first.
        $missing = app(PrerequisiteService::class)->missingCourses($user, $cohort->course);
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['cohort_id' => __('Complete these courses first: :courses', ['courses' => $missing->map->tr('title')->implode(', ')])]);
        }

        $existing = Order::query()
            ->where('user_id', $buyer->id)
            ->where('child_profile_id', $child?->id)
            ->where('cohort_id', $cohort->id)
            ->where('status', OrderStatus::Pending)
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        $subtotal = (string) $cohort->course->price;
        $vatRate = (string) config('lisan.vat_rate');
        $vat = bcmul($subtotal, bcdiv($vatRate, '100', 4), 2);

        return Order::create([
            'number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $buyer->id,
            'child_profile_id' => $child?->id,
            'course_id' => $cohort->course_id,
            'cohort_id' => $cohort->id,
            'subtotal' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vat,
            'total' => bcadd($subtotal, $vat, 2),
            'currency' => config('lisan.currency'),
            'status' => OrderStatus::Pending,
        ]);
    }

    /**
     * Start a hosted checkout for the order and return the payment (with checkout_url).
     */
    public function startCheckout(Order $order, ?PaymentMethod $method, string $returnUrl, string $cancelUrl): Payment
    {
        if ($order->status !== OrderStatus::Pending) {
            throw ValidationException::withMessages(['order' => __('This order can no longer be paid.')]);
        }

        $gateway = $this->gateways->default();

        $payment = $order->payments()->create([
            'gateway' => $gateway->name(),
            'method' => $method,
            'amount' => $order->total,
            'currency' => $order->currency,
            'status' => PaymentStatus::Initiated,
        ]);

        $session = $gateway->createCheckout($payment, [
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'customer_email' => $order->user->email,
            'customer_name' => $order->user->name,
            'locale' => app()->getLocale(),
        ]);

        $payment->update([
            'gateway_reference' => $session->reference,
            'checkout_url' => $session->checkoutUrl,
            'status' => PaymentStatus::Pending,
            'raw_response' => ['checkout' => $session->raw],
        ]);

        return $payment;
    }

    /**
     * Handle an incoming provider webhook. Idempotent per (gateway, event_id).
     */
    public function handleWebhook(string $gatewayName, Request $request): PaymentWebhookEvent
    {
        $notification = $this->gateways->driver($gatewayName)->parseWebhook($request);

        try {
            // Its own transaction (a savepoint when nested): on PostgreSQL a failed insert would otherwise abort any
            // surrounding transaction, and the lookup below would fail too.
            $event = DB::transaction(fn (): PaymentWebhookEvent => PaymentWebhookEvent::create([
                'gateway' => $gatewayName,
                'event_id' => $notification->eventId,
                'event_type' => $notification->eventType,
                'signature_valid' => $notification->signatureValid,
                'payload' => $notification->raw,
            ]));
        } catch (UniqueConstraintViolationException) {
            return PaymentWebhookEvent::where('gateway', $gatewayName)->where('event_id', $notification->eventId)->firstOrFail();
        }

        if (! $notification->signatureValid) {
            $event->update(['error' => 'Invalid signature']);
            Log::warning('Rejected payment webhook with invalid signature', ['gateway' => $gatewayName, 'event' => $notification->eventId]);

            return $event;
        }

        $payment = $this->locatePayment($gatewayName, $notification);

        if (! $payment) {
            $event->update(['error' => 'Payment not found']);

            return $event;
        }

        $this->apply($payment, $notification);
        $event->update(['payment_id' => $payment->id, 'processed_at' => now()]);

        return $event;
    }

    /**
     * Called when the customer lands back on our return URL: confirm with the provider (never trust the redirect).
     */
    public function syncFromGateway(Payment $payment): Payment
    {
        if (in_array($payment->status, [PaymentStatus::Captured, PaymentStatus::Refunded], true)) {
            return $payment;
        }

        $notification = $this->gateways->driver($payment->gateway)->fetchStatus($payment);
        $this->apply($payment, $notification);

        return $payment->refresh();
    }

    /**
     * Apply a verified status update to the payment and its order.
     */
    public function apply(Payment $payment, GatewayNotification $notification): void
    {
        DB::transaction(function () use ($payment, $notification): void {
            /** @var Payment $locked */
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PaymentStatus::Captured || $locked->status === PaymentStatus::Refunded) {
                return; // already final
            }

            if ($notification->amount !== null && bccomp($notification->amount, (string) $locked->amount, 2) !== 0) {
                $locked->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'Amount mismatch']);
                Log::error('Payment amount mismatch', ['payment' => $locked->id, 'notified' => $notification->amount]);

                return;
            }

            $raw = $locked->raw_response ?? [];
            $raw['last_notification'] = $notification->raw;

            $locked->update([
                'status' => $notification->status,
                'method' => $notification->method ?? $locked->method,
                'card_brand' => $notification->cardBrand,
                'card_last4' => $notification->cardLast4,
                'failure_reason' => $notification->failureReason,
                'raw_response' => $raw,
                'paid_at' => $notification->status === PaymentStatus::Captured ? now() : null,
            ]);

            if ($notification->status === PaymentStatus::Captured) {
                $this->markOrderPaid($locked->order()->lockForUpdate()->firstOrFail());
            } elseif (in_array($notification->status, [PaymentStatus::Failed, PaymentStatus::Cancelled], true)) {
                // Order stays pending so the learner can retry with another card.
                Log::info('Payment not completed', ['payment' => $locked->id, 'status' => $notification->status->value]);
            }
        });
    }

    private function markOrderPaid(Order $order): void
    {
        if ($order->isPaid()) {
            return;
        }

        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

        $this->enrollments->activateFromOrder($order);
        $this->invoices->issueForOrder($order);
    }

    private function locatePayment(string $gatewayName, GatewayNotification $notification): ?Payment
    {
        if ($notification->paymentId) {
            $payment = Payment::where('gateway', $gatewayName)->find($notification->paymentId);

            if ($payment) {
                return $payment;
            }
        }

        if ($notification->reference) {
            return Payment::where('gateway', $gatewayName)->where('gateway_reference', $notification->reference)->first();
        }

        return null;
    }
}
