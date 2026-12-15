<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A source of religious content (Quran text, translation, tafsir, hadith collection, audio, book) and its licence. */
class ContentSource extends Model
{
    protected $attributes = ['status' => 'proposed'];

    protected $fillable = ['kind', 'name', 'author', 'edition', 'language', 'licence_name', 'licence_url', 'licence_reference', 'attribution', 'checksum'];

    protected function casts(): array
    {
        return ['licence_confirmed_at' => 'datetime'];
    }

    public function resolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class, 'board_resolution_id');
    }

    /** Usable only when the board approved it by resolution and the licence is confirmed in writing (ground rule 3). */
    /** Qaida recordings a tutor submitted for this source (qaida_audio sources made from the tutor panel). */
    public function qaidaSubmission(): HasOne
    {
        return $this->hasOne(QaidaRecordingSubmission::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'approved' && $this->board_resolution_id !== null && $this->licence_confirmed_at !== null;
    }
}
