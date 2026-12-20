<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One Qaida item recorded by a tutor in the tutor panel (F-013). Private disk; re-recording replaces it.
 *
 * @property int $tutor_id
 * @property string $item_key
 * @property string $path
 * @property ?int $duration_ms
 */
class QaidaRecording extends Model
{
    protected $fillable = ['tutor_id', 'item_key', 'path', 'duration_ms'];

    protected function casts(): array
    {
        return ['duration_ms' => 'integer'];
    }
}
