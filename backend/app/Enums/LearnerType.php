<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum LearnerType: string implements HasLabel
{
    case Professional = 'professional';
    case Child = 'child';
    case General = 'general';

    public function label(): string
    {
        $key = 'enums.'.class_basename(self::class).'.'.$this->value;

        return trans()->has($key) ? __($key) : Str::headline($this->value);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /**
     * Types a learner may pick themselves (owner decision D-5). "Child" is never self-selected: children come through
     * the parent route, and an account already marked as a child cannot switch itself to an adult type.
     *
     * @return list<self>
     */
    public static function selfSelectable(): array
    {
        return [self::Professional, self::General];
    }

    /** @return list<string> */
    public static function selfSelectableValues(): array
    {
        return array_map(fn (self $type): string => $type->value, self::selfSelectable());
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c): array => [$c->value => $c->label()])->all();
    }
}
