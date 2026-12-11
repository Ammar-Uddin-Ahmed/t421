<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum PayoutStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';

    public function getLabel(): string
    {
        $key = 'enums.PayoutStatus.'.$this->value;

        return trans()->has($key) ? __($key) : Str::headline($this->value);
    }
}
