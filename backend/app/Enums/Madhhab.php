<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Schools of fiqh. Owner decision 4: the four Sunni schools side by side; Ja'fari only once Ja'fari scholars sit on the board. */
enum Madhhab: string implements HasLabel
{
    case Hanafi = 'hanafi';
    case Shafii = 'shafii';
    case Maliki = 'maliki';
    case Hanbali = 'hanbali';
    case Jafari = 'jafari';

    public function getLabel(): string
    {
        return __(match ($this) {
            self::Hanafi => 'Hanafi',
            self::Shafii => "Shafi'i",
            self::Maliki => 'Maliki',
            self::Hanbali => 'Hanbali',
            self::Jafari => "Ja'fari",
        });
    }

    /** @return list<self> */
    public static function sunni(): array
    {
        return [self::Hanafi, self::Shafii, self::Maliki, self::Hanbali];
    }
}
