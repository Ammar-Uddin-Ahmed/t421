<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

/**
 * F-104: which app shows a course. Every listing (API, both websites, both mobile apps) filters by the app of the
 * request (App\Services\AppProfile): Lisan Pro shows pro and both, Lisan Quran shows quran and both, the combined
 * site shows everything.
 */
enum AppScope: string implements HasLabel
{
    case Quran = 'quran';
    case Pro = 'pro';
    case Both = 'both';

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

    /**
     * Scope values an app shows, or null when it shows everything (the combined site).
     *
     * @return list<string>|null
     */
    public static function valuesFor(string $appKey): ?array
    {
        return in_array($appKey, [self::Pro->value, self::Quran->value], true) ? [$appKey, self::Both->value] : null;
    }
}
