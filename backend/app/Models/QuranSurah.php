<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyQuranRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Surah metadata from Tanzil's quran-data.xml. Only fields present in the file are filled; the rest stay null.
 * Read-only: rows are written only by `php artisan quran:import`. No mass-write API.
 */
class QuranSurah extends Model
{
    use ReadOnlyQuranRecord;

    protected $table = 'quran_surahs';

    protected $primaryKey = 'surah';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['imported_at' => 'datetime'];
    }
}
