<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Gateways\AlinmaPayGateway;
use App\Services\Payments\Gateways\SandboxGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function default(): PaymentGateway
    {
        return $this->driver((string) config('lisan.payments.gateway'));
    }

    public function driver(string $name): PaymentGateway
    {
        return match ($name) {
            'sandbox' => app(SandboxGateway::class),
            'alinma' => app(AlinmaPayGateway::class),
            default => throw new InvalidArgumentException("Unknown payment gateway [{$name}]."),
        };
    }
}
