<?php

namespace App\Enums;

use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;

/**
 * Age band stored instead of a full date of birth (data minimisation, files 30 and 31).
 * The band edges are a PROPOSAL FOR COUNSEL: consent ages differ by market (file 13).
 */
enum AgeBand: string implements HasLabel
{
    case Age3To5 = '3-5';
    case Age6To8 = '6-8';
    case Age9To12 = '9-12';
    case Age13To15 = '13-15';
    case Age16To17 = '16-17';
    case Adult = '18+';

    public function label(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function isChild(): bool
    {
        return $this !== self::Adult;
    }

    /** Bands a parent may pick for a child profile. */
    public static function childBands(): array
    {
        return array_values(array_filter(self::cases(), fn (self $band): bool => $band->isChild()));
    }

    /** @return list<string> */
    public static function childValues(): array
    {
        return array_map(fn (self $band): string => $band->value, self::childBands());
    }

    /** Maps a whole-year age to its band. Ages under 3 have no band (null). */
    public static function fromAge(int $years): ?self
    {
        return match (true) {
            $years < 3 => null,
            $years <= 5 => self::Age3To5,
            $years <= 8 => self::Age6To8,
            $years <= 12 => self::Age9To12,
            $years <= 15 => self::Age13To15,
            $years <= 17 => self::Age16To17,
            default => self::Adult,
        };
    }

    public static function fromBirthDate(CarbonInterface $birthDate, ?CarbonInterface $on = null): ?self
    {
        return self::fromAge((int) $birthDate->diffInYears($on ?? now(), absolute: true));
    }
}
