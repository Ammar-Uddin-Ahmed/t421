<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A tutor's Qaida recordings, frozen when submitted and proposed to the board as a qaida_audio content source.
 *
 * @property int $tutor_id
 * @property int $content_source_id
 * @property int $item_count
 * @property array<string, string> $clips item_key => private-disk path
 * @property ?Carbon $published_at
 */
class QaidaRecordingSubmission extends Model
{
    protected $fillable = ['tutor_id', 'content_source_id', 'item_count', 'clips', 'published_at'];

    protected function casts(): array
    {
        return ['clips' => 'array', 'published_at' => 'datetime', 'item_count' => 'integer'];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class, 'content_source_id');
    }
}
