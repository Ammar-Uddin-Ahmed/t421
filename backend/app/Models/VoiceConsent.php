<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F-091 consent for voice data. scope "transcription": the account holder (an adult) opted in to sending recordings to
 * the speech service. scope "recording" with guardian_id: a parent's consent for a child account to keep recordings for
 * the teacher. Active while withdrawn_at is null.
 */
class VoiceConsent extends Model
{
    public const SCOPE_TRANSCRIPTION = 'transcription';

    public const SCOPE_RECORDING = 'recording';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['given_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    /**
     * @param  Builder<VoiceConsent>  $query
     * @return Builder<VoiceConsent>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('withdrawn_at');
    }
}
