<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A child learner's place in the kid reader (F-010).
 *
 * @property int $user_id
 * @property int $surah
 * @property int $ayah
 * @property int $ayat_read
 */
class KidReaderPosition extends Model
{
    protected $fillable = ['user_id', 'surah', 'ayah', 'ayat_read'];

    protected function casts(): array
    {
        return ['surah' => 'integer', 'ayah' => 'integer', 'ayat_read' => 'integer'];
    }
}
