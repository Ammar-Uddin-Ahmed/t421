<?php

namespace App\Services\Speech;

use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\PhraseVariant;
use App\Models\Track;
use App\Models\User;
use App\Models\VoiceRecording;
use App\Models\VoiceSubmission;
use App\Services\PhraseService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Learner recordings (F-016, F-017, F-036) under the F-091 rules: private disk, encrypted at rest, expiry on every row,
 * deletable by the learner, sent to the speech service only when VoicePolicy allows it. Also the teacher inbox.
 */
class VoiceRecordingService
{
    public function __construct(
        private VoicePolicy $policy,
        private SpeechToText $speech,
        private SpokenTextAligner $aligner,
        private PhraseService $phrases,
    ) {}

    /**
     * @param  array{kind: string, surah?: int|null, ayah_from?: int|null, ayah_to?: int|null, phrase_variant_id?: int|null, duration_ms?: int|null}  $data
     */
    public function store(User $user, UploadedFile $audio, array $data): VoiceRecording
    {
        if ($refusal = $this->policy->recordRefusal($user)) {
            throw new AuthorizationException($refusal);
        }

        $attributes = ['kind' => $data['kind'], 'duration_ms' => $data['duration_ms'] ?? null];
        if ($data['kind'] === VoiceRecording::KIND_RECITATION) {
            $from = (int) ($data['ayah_from'] ?? 0);
            $to = (int) ($data['ayah_to'] ?? $from);
            $attributes += ['surah' => (int) $data['surah'], 'ayah_from' => $from, 'ayah_to' => max($from, $to)];
            if ($this->ayahText((int) $data['surah'], $from, max($from, $to)) === '') {
                throw ValidationException::withMessages(['ayah_from' => __('This verse is not in the imported Quran text.')]);
            }
        } else {
            $variant = PhraseVariant::query()->published()->with('phrase.lesson.module')->find($data['phrase_variant_id'] ?? 0);
            if ($variant === null || ! $this->phrases->canAccess($user, $variant->phrase->lesson)) {
                throw ValidationException::withMessages(['phrase_variant_id' => __('This phrase is not available.')]);
            }
            $attributes['phrase_variant_id'] = $variant->id;
        }

        $disk = (string) config('lisan.speech.disk');
        $encrypt = (bool) config('lisan.speech.encrypt_at_rest');
        $bytes = (string) file_get_contents($audio->getRealPath());
        $path = 'voice/'.$user->id.'/'.Str::uuid().'.'.($encrypt ? 'enc' : $this->extension($audio));
        Storage::disk($disk)->put($path, $encrypt ? Crypt::encryptString($bytes) : $bytes);

        return VoiceRecording::query()->create($attributes + [
            'user_id' => $user->id,
            'disk' => $disk,
            'path' => $path,
            'mime' => $this->mime($audio),
            'size_bytes' => strlen($bytes),
            'encrypted' => $encrypt,
            'expires_at' => now()->addDays((int) config('lisan.speech.retention_days')),
        ]);
    }

    /** Transcribe and compare with the expected words. Refused (403) when the account may not use the speech service. */
    public function check(VoiceRecording $recording): VoiceRecording
    {
        $user = $recording->user;
        if (! $this->policy->canTranscribe($user)) {
            throw new AuthorizationException($user->isMinor()
                ? __('Recordings from a child account are never sent to the speech service. Send it to your teacher instead.')
                : __('Turn on speech checking first: your recording is then sent to the speech service.'));
        }

        $expected = $this->expectedText($recording);
        $transcription = $this->speech->transcribe($this->audio($recording), 'recording.'.$this->extensionForMime($recording->mime), 'ar', null);
        $result = $this->aligner->align($expected, $transcription->text, $transcription->words, $transcription->durationSeconds);

        $recording->forceFill([
            'transcript' => $transcription->text,
            'sent_to_speech_service' => true,
            'check_result' => $result,
            'accuracy_score' => $result['accuracy'],
            'fluency_score' => $result['fluency'],
            'checked_at' => now(),
        ])->save();

        return $recording;
    }

    /** One-off transcription with nothing kept (voice search, voice commands, dictation): the upload is discarded. */
    public function transcribeOnly(User $user, UploadedFile $audio, string $language = 'ar'): Transcription
    {
        if (! $this->policy->canTranscribe($user)) {
            throw new AuthorizationException($user->isMinor()
                ? __('Voice commands are not available for child accounts.')
                : __('Turn on speech checking first: your recording is then sent to the speech service.'));
        }

        return $this->speech->transcribe((string) file_get_contents($audio->getRealPath()), 'speech.'.$this->extension($audio), $language);
    }

    public function expectedText(VoiceRecording $recording): string
    {
        if ($recording->isRecitation()) {
            return $this->ayahText((int) $recording->surah, (int) $recording->ayah_from, (int) ($recording->ayah_to ?: $recording->ayah_from));
        }

        return (string) $recording->phraseVariant?->text_ar;
    }

    /** The stored ayat, verbatim, joined by spaces; '' when any is missing. */
    public function ayahText(int $surah, int $from, int $to): string
    {
        if ($surah < 1 || $from < 1 || $to < $from || $to - $from + 1 > (int) config('lisan.speech.max_ayat_per_recording')) {
            return '';
        }
        $texts = DB::table('quran_ayat')->where('surah', $surah)->whereBetween('ayah', [$from, $to])->orderBy('ayah')->pluck('text');

        return $texts->count() === $to - $from + 1 ? $texts->implode(' ') : '';
    }

    /** The decrypted audio bytes. */
    public function audio(VoiceRecording $recording): string
    {
        $stored = (string) Storage::disk($recording->disk)->get($recording->path);

        return $recording->encrypted ? Crypt::decryptString($stored) : $stored;
    }

    /** Deletes the audio and the row. Teacher feedback stays, without the audio. */
    public function delete(VoiceRecording $recording): void
    {
        DB::transaction(function () use ($recording): void {
            VoiceSubmission::query()->where('voice_recording_id', $recording->id)->update(['audio_purged_at' => now()]);
            $recording->delete();
        });
        Storage::disk($recording->disk)->delete($recording->path);
    }

    /** F-091 retention: deletes every recording past its expiry. Returns how many were deleted. */
    public function purgeExpired(): int
    {
        $count = 0;
        VoiceRecording::query()->where('expires_at', '<', now())->orderBy('id')->each(function (VoiceRecording $recording) use (&$count): void {
            $this->delete($recording);
            $count++;
        });

        return $count;
    }

    /** The cohort (with a tutor) the learner's recording goes to: a cohort of the matching track first. */
    public function cohortFor(User $user, VoiceRecording $recording, ?int $cohortId = null): ?Cohort
    {
        $enrollments = $user->activeEnrollments()->with('cohort', 'course.track')->whereNotNull('cohort_id')->get()
            ->filter(fn (Enrollment $e): bool => $e->cohort !== null && $e->cohort->tutor_id !== null);

        if ($cohortId !== null) {
            return $enrollments->firstWhere('cohort_id', $cohortId)?->cohort;
        }

        $courseId = $recording->phraseVariant?->phrase?->lesson?->module?->course_id;
        $preferred = $enrollments->first(fn (Enrollment $e): bool => $courseId !== null
            ? $e->course_id === $courseId
            : $e->course?->track?->code === Track::QURAN);

        return ($preferred ?? $enrollments->first())?->cohort;
    }

    public function submit(User $user, VoiceRecording $recording, ?string $note = null, ?int $cohortId = null): VoiceSubmission
    {
        abort_unless($recording->user_id === $user->id, 404);
        $cohort = $this->cohortFor($user, $recording, $cohortId);
        if ($cohort === null) {
            throw ValidationException::withMessages(['cohort_id' => __('Join a class with a teacher to send recordings.')]);
        }

        $open = $recording->submissions()->where('status', VoiceSubmission::STATUS_SUBMITTED)->first();
        if ($open) {
            $open->update(['note' => $note]);

            return $open;
        }

        return $recording->submissions()->create([
            'user_id' => $user->id,
            'cohort_id' => $cohort->id,
            'tutor_id' => $cohort->tutor_id,
            'kind' => $recording->kind,
            'reference' => Str::limit($recording->reference(), 115),
            'note' => $note,
            'status' => VoiceSubmission::STATUS_SUBMITTED,
        ]);
    }

    /** The teacher scores (tajweed for recitations, pronunciation for phrases, 0-100) and comments. */
    public function review(User $reviewer, VoiceSubmission $submission, ?int $score, ?string $feedback): VoiceSubmission
    {
        if (! $reviewer->isAdmin() && $submission->tutor_id !== $reviewer->id) {
            throw new AuthorizationException(__('This recording was sent to another teacher.'));
        }
        if ($score === null && blank($feedback)) {
            throw ValidationException::withMessages(['feedback' => __('Give a score or a comment.')]);
        }

        $submission->update([
            'teacher_score' => $score === null ? null : max(0, min(100, $score)),
            'feedback' => $feedback,
            'status' => VoiceSubmission::STATUS_REVIEWED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        return $submission;
    }

    private function mime(UploadedFile $audio): string
    {
        $mime = (string) ($audio->getMimeType() ?: $audio->getClientMimeType());

        return Str::limit($mime === 'application/octet-stream' || $mime === '' ? (string) $audio->getClientMimeType() : $mime, 75, '');
    }

    private function extension(UploadedFile $audio): string
    {
        $extension = strtolower((string) ($audio->getClientOriginalExtension() ?: $audio->guessExtension()));

        return in_array($extension, ['webm', 'm4a', 'mp4', 'mp3', 'wav', 'ogg', 'oga', 'aac', 'caf'], true) ? $extension : 'webm';
    }

    private function extensionForMime(string $mime): string
    {
        return match (true) {
            str_contains($mime, 'webm') => 'webm',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'wav') => 'wav',
            str_contains($mime, 'mpeg') => 'mp3',
            default => 'm4a',
        };
    }
}
