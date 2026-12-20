<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

/**
 * One learner recording (F-016, F-017, F-036). The audio is on the private disk, encrypted at rest (F-091); write and
 * delete it only through App\Services\Speech\VoiceRecordingService so the file and the row stay together.
 */
class VoiceRecording extends Model
{
    public const KIND_RECITATION = 'recitation';

    public const KIND_PHRASE = 'phrase';

    /** Minutes a signed audio link stays valid. */
    public const AUDIO_URL_MINUTES = 30;

    protected $guarded = ['id'];

    protected $hidden = ['transcript', 'path', 'disk'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'transcript' => 'encrypted',
            'check_result' => 'array',
            'encrypted' => 'boolean',
            'sent_to_speech_service' => 'boolean',
            'checked_at' => 'datetime',
            'expires_at' => 'datetime',
            'surah' => 'integer',
            'ayah_from' => 'integer',
            'ayah_to' => 'integer',
            'accuracy_score' => 'integer',
            'fluency_score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function phraseVariant(): BelongsTo
    {
        return $this->belongsTo(PhraseVariant::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(VoiceSubmission::class);
    }

    public function isRecitation(): bool
    {
        return $this->kind === self::KIND_RECITATION;
    }

    /** "2:255" or "2:255-257". */
    public function reference(): string
    {
        if ($this->isRecitation()) {
            return $this->surah.':'.$this->ayah_from.($this->ayah_to && $this->ayah_to !== $this->ayah_from ? '-'.$this->ayah_to : '');
        }

        return (string) ($this->phraseVariant?->phrase?->tr('meaning') ?? $this->phraseVariant?->text_ar ?? '');
    }

    /**
     * Short-lived signed link that streams the decrypted audio (web, apps and the tutor panel). The signature covers the
     * path only (route middleware signed:relative), so the apps may point the host at the origin they can reach.
     */
    public function audioUrl(): string
    {
        return url(URL::temporarySignedRoute('voice.audio', now()->addMinutes(self::AUDIO_URL_MINUTES), ['recording' => $this->id], absolute: false));
    }
}
