<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Common European Framework of Reference levels (F-035). Labels use the Council of Europe's own level names. */
enum CefrLevel: string implements HasLabel
{
    case A1 = 'A1';
    case A2 = 'A2';
    case B1 = 'B1';
    case B2 = 'B2';
    case C1 = 'C1';
    case C2 = 'C2';

    public function label(): string
    {
        return $this->value.' · '.__('enums.CefrLevel.'.$this->value);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /** Position in the scale, A1 = 0. */
    public function rank(): int
    {
        return array_search($this, self::cases(), true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c): array => [$c->value => $c->label()])->all();
    }
}
