<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum UserRole: string implements HasLabel
{
    case Student = 'student';
    case Parent = 'parent';
    case Tutor = 'tutor';
    case Scholar = 'scholar';
    case Admin = 'admin';

    public function label(): string
    {
        $key = 'enums.'.class_basename(self::class).'.'.$this->value;

        return trans()->has($key) ? __($key) : Str::headline($this->value);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c): array => [$c->value => $c->label()])->all();
    }
}
