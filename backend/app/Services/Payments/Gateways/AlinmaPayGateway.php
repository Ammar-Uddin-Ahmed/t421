<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\Payments\Data\RefundResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Alinma Pay driver (hosted payment page: Mada, Visa, Mastercard, Apple Pay).
 *
 * IMPORTANT: Alinma Pay does not publish public merchant API docs. Endpoint paths, field names
 * and the signature header below follow the common hosted-checkout pattern and are isolated in
 * this class and config/lisan.php so they can be aligned with the official spec as soon as the
 * sandbox credentials and integration guide are received. Nothing outside this class needs to change.
 */
class AlinmaPayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'alinma';
    }

    public function createCheckout(Payment $payment, array $options): CheckoutSession
    {
        $response = $this->client()->post('/v1/checkout/sessions', [
            'merchant_id' => $this->config('merchant_id'),
            'terminal_id' => $this->config('terminal_id'),
            'merchant_reference' => $payment->order->number.'-'.$payment->id,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'payment_methods' => ['MADA', 'VISA', 'MASTERCARD', 'APPLEPAY'],
            'apple_pay_merchant_id' => $this->config('apple_pay_merchant_id'),
            'customer' => [
                'name' => $options['customer_name'] ?? null,
                'email' => $options['customer_email'] ?? null,
            ],
            'language' => $options['locale'] ?? 'en',
            'return_url' => $options['return_url'],
            'cancel_url' => $options['cancel_url'],
            'notification_url' => route('webhooks.payments', ['gateway' => 'alinma']),
            'metadata' => ['payment_id' => $payment->id],
        ])->throw()->json();

        $url = $response['checkout_url'] ?? $response['redirect_url'] ?? null;

        if (! $url) {
            throw new RuntimeException('Alinma Pay did not return a checkout URL.');
        }

        return new CheckoutSession($url, $response['id'] ?? $response['transaction_id'] ?? null, $response);
    }

    public function parseWebhook(Request $request): GatewayNotification
    {
        $body = $request->getContent();
        $expected = hash_hmac('sha256', $body, (string) $this->config('webhook_secret'));
        $valid = filled($this->config('webhook_secret'))
            && hash_equals($expected, (string) $request->header('X-Alinma-Signature'));

        return $this->toNotification(json_decode($body, true) ?: [], $valid);
    }

    public function fetchStatus(Payment $payment): GatewayNotification
    {
        $data = $this->client()->get('/v1/payments/'.$payment->gateway_reference)->throw()->json();

        return $this->toNotification($data + ['event_id' => 'status_'.$payment->id.'_'.now()->timestamp], true);
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        $response = $this->client()->post('/v1/payments/'.$payment->gateway_reference.'/refunds', [
            'amount' => $amount,
            'currency' => $payment->currency,
            'reason' => $reason,
        ]);

        return new RefundResult(
            successful: $response->successful(),
            reference: $response->json('id') ?? $response->json('refund_id'),
            message: $response->json('message'),
            raw: $response->json() ?? [],
        );
    }

    private function client(): PendingRequest
    {
        if (blank($this->config('api_key'))) {
            throw new RuntimeException('Alinma Pay credentials are not configured. Set PAYMENT_GATEWAY=sandbox or add ALINMA_PAY_* keys.');
        }

        return Http::baseUrl((string) $this->config('base_url'))
            ->withToken((string) $this->config('api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) $this->config('timeout'))
            ->retry(2, 300, throw: false);
    }

    private function config(string $key): mixed
    {
        return config('lisan.payments.alinma.'.$key);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toNotification(array $data, bool $valid): GatewayNotification
    {
        $status = match (Str::upper((string) ($data['status'] ?? ''))) {
            'CAPTURED', 'PAID', 'APPROVED', 'SUCCESS' => PaymentStatus::Captured,
            'FAILED', 'DECLINED', 'REJECTED' => PaymentStatus::Failed,
            'CANCELLED', 'CANCELED', 'EXPIRED' => PaymentStatus::Cancelled,
            'REFUNDED' => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        };

        return new GatewayNotification(
            eventId: (string) ($data['event_id'] ?? $data['notification_id'] ?? Str::uuid()),
            reference: $data['id'] ?? $data['transaction_id'] ?? null,
            status: $status,
            signatureValid: $valid,
            paymentId: isset($data['metadata']['payment_id']) ? (int) $data['metadata']['payment_id'] : null,
            eventType: $data['event_type'] ?? null,
            method: PaymentMethod::tryFrom(Str::lower((string) ($data['payment_method'] ?? ''))),
            cardBrand: $data['card']['brand'] ?? null,
            cardLast4: $data['card']['last4'] ?? null,
            amount: isset($data['amount']) ? (string) $data['amount'] : null,
            failureReason: $data['failure_reason'] ?? $data['message'] ?? null,
            raw: $data,
        );
    }
}
