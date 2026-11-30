<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\Payments\Data\RefundResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Local stand-in for Alinma Pay. It renders a simulated hosted payment page
 * (Mada / Visa / Mastercard / Apple Pay) and emits HMAC-signed notifications in the same
 * shape the real webhook handler consumes, so the whole flow can be demoed end to end.
 */
class SandboxGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'sandbox';
    }

    public function createCheckout(Payment $payment, array $options): CheckoutSession
    {
        $reference = 'SBX-'.strtoupper(Str::random(12));

        $url = URL::temporarySignedRoute('payments.sandbox.show', now()->addHour(), [
            'payment' => $payment->id,
            'return' => $options['return_url'],
            'cancel' => $options['cancel_url'],
        ]);

        return new CheckoutSession($url, $reference, ['sandbox' => true, 'reference' => $reference]);
    }

    /**
     * Build the signed payload the sandbox "provider" sends after the customer acts on the page.
     *
     * @return array{payload: array<string, mixed>, signature: string}
     */
    public function buildNotification(Payment $payment, bool $approved, PaymentMethod $method): array
    {
        $payload = [
            'event_id' => 'evt_'.Str::lower(Str::random(16)),
            'event_type' => $approved ? 'payment.captured' : 'payment.failed',
            'payment_id' => $payment->id,
            'reference' => $payment->gateway_reference,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'status' => $approved ? 'captured' : 'failed',
            'method' => $method->value,
            'card_brand' => $method === PaymentMethod::ApplePay ? 'visa' : $method->value,
            'card_last4' => (string) random_int(1000, 9999),
            'failure_reason' => $approved ? null : 'Card declined by issuer (sandbox)',
            'occurred_at' => now()->toIso8601String(),
        ];

        return ['payload' => $payload, 'signature' => $this->sign(json_encode($payload))];
    }

    public function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) config('lisan.payments.sandbox.webhook_secret'));
    }

    public function parseWebhook(Request $request): GatewayNotification
    {
        $body = $request->getContent();
        $valid = hash_equals($this->sign($body), (string) $request->header('X-Sandbox-Signature'));
        $data = json_decode($body, true) ?: [];

        return $this->toNotification($data, $valid);
    }

    public function fetchStatus(Payment $payment): GatewayNotification
    {
        $last = $payment->raw_response['last_notification'] ?? null;

        if (! $last) {
            return new GatewayNotification(
                eventId: 'status_'.$payment->id.'_'.now()->timestamp,
                reference: $payment->gateway_reference,
                status: $payment->status,
                signatureValid: true,
                paymentId: $payment->id,
            );
        }

        return $this->toNotification($last, true);
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        return new RefundResult(true, 'SBX-RF-'.strtoupper(Str::random(10)), 'Refunded (sandbox)', [
            'amount' => $amount,
            'reason' => $reason,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toNotification(array $data, bool $valid): GatewayNotification
    {
        return new GatewayNotification(
            eventId: (string) ($data['event_id'] ?? Str::uuid()),
            reference: $data['reference'] ?? null,
            status: PaymentStatus::tryFrom((string) ($data['status'] ?? '')) ?? PaymentStatus::Pending,
            signatureValid: $valid,
            paymentId: isset($data['payment_id']) ? (int) $data['payment_id'] : null,
            eventType: $data['event_type'] ?? null,
            method: PaymentMethod::tryFrom((string) ($data['method'] ?? '')),
            cardBrand: $data['card_brand'] ?? null,
            cardLast4: $data['card_last4'] ?? null,
            amount: $data['amount'] ?? null,
            failureReason: $data['failure_reason'] ?? null,
            raw: $data,
        );
    }
}
