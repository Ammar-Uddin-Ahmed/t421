<?php

namespace App\Http\Resources;

use App\Models\VoiceRecording;
use App\Models\VoiceSubmission;
use App\Services\Speech\LicensedRecitation;
use App\Services\Speech\VoiceRecordingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One of the learner's own recordings, with the word check (F-017, F-036) and the teacher's feedback (F-016).
 * "accuracy" is recitation accuracy from the transcript, never a tajweed score; teacher_score is the teacher's.
 *
 * @mixin VoiceRecording
 */
class VoiceRecordingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $submission = $this->submissions->sortByDesc('id')->first();
        $reciter = $this->isRecitation() ? app(LicensedRecitation::class)->forAyah((int) $this->surah, (int) $this->ayah_from) : null;

        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'reference' => $this->reference(),
            'surah' => $this->surah,
            'ayah_from' => $this->ayah_from,
            'ayah_to' => $this->ayah_to,
            'phrase_variant_id' => $this->phrase_variant_id,
            'expected_text' => app(VoiceRecordingService::class)->expectedText($this->resource),
            'duration_ms' => $this->duration_ms,
            'audio_url' => $this->audioUrl(),
            'reciter' => $reciter,
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'sent_to_speech_service' => $this->sent_to_speech_service,
            'transcript' => $this->checked_at ? $this->transcript : null,
            'check' => $this->check_result,
            'submission' => $submission instanceof VoiceSubmission ? [
                'id' => $submission->id,
                'status' => $submission->status,
                'note' => $submission->note,
                'teacher' => $submission->tutor?->name,
                'teacher_score' => $submission->teacher_score,
                'teacher_score_label' => $this->isRecitation() ? __('Tajweed (teacher)') : __('Pronunciation (teacher)'),
                'feedback' => $submission->feedback,
                'reviewed_at' => $submission->reviewed_at?->toIso8601String(),
            ] : null,
        ];
    }
}
