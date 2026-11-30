<?php

namespace App\Services\Payments\Data;

final readonly class RefundResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public bool $successful,
        public ?string $reference = null,
        public ?string $message = null,
        public array $raw = [],
    ) {}
}
