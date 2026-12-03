<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyQuranRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * One ayah of the Quran, stored verbatim as published by the Tanzil Project (CC BY 3.0, changing it is not allowed).
 * Read-only: rows are written only by `php artisan quran:import`. No mass-write API.
 */
class QuranAyah extends Model
{
    use ReadOnlyQuranRecord;

    protected $table = 'quran_ayat';

    public $timestamps = false;

    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['imported_at' => 'datetime'];
    }
}
