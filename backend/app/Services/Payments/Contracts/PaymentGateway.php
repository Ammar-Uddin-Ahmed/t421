<?php

namespace App\Services\Payments\Contracts;

use App\Models\Payment;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\Payments\Data\RefundResult;
use Illuminate\Http\Request;

/**
 * A payment provider driver. Alinma Pay and the local sandbox both implement this,
 * so the rest of the app never talks to a provider directly.
 */
interface PaymentGateway
{
    public function name(): string;

    /**
     * Create a hosted checkout for the payment and return where to send the customer.
     *
     * @param  array{return_url: string, cancel_url: string, customer_email?: string, customer_name?: string, locale?: string}  $options
     */
    public function createCheckout(Payment $payment, array $options): CheckoutSession;

    /** Parse and verify (signature) an incoming server-to-server notification. */
    public function parseWebhook(Request $request): GatewayNotification;

    /** Ask the provider for the authoritative status (used on the customer return URL). */
    public function fetchStatus(Payment $payment): GatewayNotification;

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult;
}
