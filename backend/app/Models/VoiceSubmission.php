<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A recording sent to the learner's cohort tutor (F-016 teacher inbox). Written only by VoiceRecordingService. */
class VoiceSubmission extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_REVIEWED = 'reviewed';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'audio_purged_at' => 'datetime', 'teacher_score' => 'integer'];
    }

    public function recording(): BelongsTo
    {
        return $this->belongsTo(VoiceRecording::class, 'voice_recording_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function isReviewed(): bool
    {
        return $this->status === self::STATUS_REVIEWED;
    }
}
