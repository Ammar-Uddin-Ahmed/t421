<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Quran rows are written only by the `quran:import` command (through the query builder, after the file checksum
 * and count checks). Any attempt to create, update or delete through Eloquent throws.
 */
trait ReadOnlyQuranRecord
{
    public static function bootReadOnlyQuranRecord(): void
    {
        foreach (['creating', 'updating', 'deleting'] as $event) {
            static::$event(function (): never {
                throw new LogicException('Quran records are read-only; they are written only by `php artisan quran:import`.');
            });
        }
    }
}
