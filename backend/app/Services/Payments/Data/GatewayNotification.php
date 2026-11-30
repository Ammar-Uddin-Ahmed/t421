<?php

namespace App\Services\Payments\Data;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;

/**
 * Normalised payment status update coming from any gateway (webhook or status query).
 */
final readonly class GatewayNotification
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $eventId,
        public ?string $reference,
        public PaymentStatus $status,
        public bool $signatureValid,
        public ?int $paymentId = null,
        public ?string $eventType = null,
        public ?PaymentMethod $method = null,
        public ?string $cardBrand = null,
        public ?string $cardLast4 = null,
        public ?string $amount = null,
        public ?string $failureReason = null,
        public array $raw = [],
    ) {}
}
