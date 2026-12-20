<?php

namespace App\Services\Ai;

use RuntimeException;

/** The model could not be used (not configured, network, rate limit, overload, API error). Callers fail closed. */
class AiUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $errorType, ?int $status = null)
    {
        parent::__construct("AI service unavailable: {$errorType}".($status ? " ({$status})" : ''));
    }
}
