<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum CredentialStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        $key = 'enums.CredentialStatus.'.$this->value;

        return trans()->has($key) ? __($key) : Str::headline($this->value);
    }
}
