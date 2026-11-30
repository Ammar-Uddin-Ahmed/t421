<?php

namespace App\Filament\Support;

use BackedEnum;

/**
 * Maps any status enum/string used across the platform to a Filament badge colour.
 */
class StatusColor
{
    public static function for(BackedEnum|string|null $state): string
    {
        $value = $state instanceof BackedEnum ? (string) $state->value : (string) $state;

        return match ($value) {
            'paid', 'captured', 'active', 'completed', 'live', 'open', 'running' => 'success',
            'pending', 'initiated', 'scheduled', 'requested', 'processing', 'draft', 'partially_refunded' => 'warning',
            'failed', 'cancelled' => 'danger',
            'refunded', 'ended', 'full' => 'gray',
            'invoice' => 'primary',
            'credit_note' => 'danger',
            default => 'gray',
        };
    }
}
