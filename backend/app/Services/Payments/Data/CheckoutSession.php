<?php

namespace App\Services\Payments\Data;

final readonly class CheckoutSession
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $checkoutUrl,
        public ?string $reference,
        public array $raw = [],
    ) {}
}
