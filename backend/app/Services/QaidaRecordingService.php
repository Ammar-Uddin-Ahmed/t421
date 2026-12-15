<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Models\AuditLog;
use App\Models\ContentSource;
use App\Models\QaidaRecording;
use App\Models\QaidaRecordingSubmission;
use App\Models\QuranEdition;
use App\Models\User;
use App\Support\Qaida;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Qaida recordings by a tutor (F-013): record each item in the tutor panel, submit the set to the board, and, once the
 * board approves the source and the licence is confirmed in writing, publish it to the kids Qaida player through the
 * usual Qaida audio import (with all its checks).
 */
class QaidaRecordingService
{
    public const DIR = 'qaida-recordings';

    /** Formats browsers record in (MediaRecorder): webm/opus in Chrome, Edge and Firefox; mp4 (m4a) in Safari. */
    public const EXTENSIONS = ['webm', 'm4a', 'mp3', 'ogg', 'wav'];

    public function save(User $tutor, string $key, UploadedFile $clip, ?int $durationMs = null): QaidaRecording
    {
        $this->assertTutor($tutor);
        if (! in_array($key, Qaida::itemKeys(), true)) {
            throw ValidationException::withMessages(['clip' => __('That Qaida item does not exist.')]);
        }
        $ext = $this->extension($clip);
        if ($clip->getSize() > 5 * 1024 * 1024 || $clip->getSize() < 200) {
            throw ValidationException::withMessages(['clip' => __('The recording is empty or too long. Keep each clip under a minute.')]);
        }

        $existing = QaidaRecording::query()->where('tutor_id', $tutor->id)->where('item_key', $key)->first();
        $path = $clip->storeAs(self::DIR."/{$tutor->id}", "{$key}-".now()->format('YmdHis').".{$ext}", 'local');
        $path = $this->toMp3($path);
        if ($existing && $existing->path !== $path) {
            Storage::disk('local')->delete($existing->path);
        }

        return QaidaRecording::query()->updateOrCreate(
            ['tutor_id' => $tutor->id, 'item_key' => $key],
            ['path' => $path, 'duration_ms' => $durationMs !== null ? max(0, min($durationMs, 600000)) : null],
        );
    }

    public function delete(User $tutor, string $key): void
    {
        $this->assertTutor($tutor);
        $rec = QaidaRecording::query()->where('tutor_id', $tutor->id)->where('item_key', $key)->first();
        if ($rec) {
            Storage::disk('local')->delete($rec->path);
            $rec->delete();
        }
    }

    /** @return array<string, QaidaRecording> item_key => recording */
    public function recordings(User $tutor): array
    {
        return QaidaRecording::query()->where('tutor_id', $tutor->id)->get()->keyBy('item_key')->all();
    }

    /**
     * Freeze the tutor's clips (copies, so re-recording later never changes what the board heard) and propose them to
     * the board as a qaida_audio content source credited to the tutor.
     */
    public function submit(User $tutor): QaidaRecordingSubmission
    {
        $this->assertTutor($tutor);
        $recordings = $this->recordings($tutor);
        if ($recordings === []) {
            throw ValidationException::withMessages(['submit' => __('Record at least one Qaida item first.')]);
        }

        return DB::transaction(function () use ($tutor, $recordings): QaidaRecordingSubmission {
            $source = ContentSource::query()->create([
                'kind' => QuranDataKind::QaidaAudio->value,
                'name' => __('Qaida recordings by :name', ['name' => $tutor->name]).' ('.now()->toDateString().')',
                'author' => $tutor->name,
                'attribution' => __('Qaida sounds recorded by :name for Lisan', ['name' => $tutor->name]),
                'licence_name' => __('Recorded for Fandaqah by a Lisan tutor'),
            ]);
            $submission = QaidaRecordingSubmission::query()->create([
                'tutor_id' => $tutor->id, 'content_source_id' => $source->id, 'item_count' => count($recordings), 'clips' => [],
            ]);

            $disk = Storage::disk('local');
            $clips = [];
            foreach (Qaida::itemKeys() as $key) {
                if (! isset($recordings[$key])) {
                    continue;
                }
                $ext = pathinfo($recordings[$key]->path, PATHINFO_EXTENSION);
                $frozen = self::DIR."/submissions/{$submission->id}/{$key}.{$ext}";
                $disk->copy($recordings[$key]->path, $frozen);
                $clips[$key] = $frozen;
            }
            $submission->forceFill(['clips' => $clips])->save();
            AuditLog::record($tutor, 'qaida_recordings.submitted', $source, ['items' => count($clips)]);

            return $submission;
        });
    }

    /**
     * Publish an approved submission to the kids Qaida player: the usual Qaida audio import, so the source must be
     * approved by board resolution with the licence confirmed in writing.
     *
     * @return array{edition: QuranEdition, rows: int, checksum: string}
     *
     * @throws QuranImportRefused
     */
    public function publish(QaidaRecordingSubmission $submission, ?User $actor = null, bool $dryRun = false): array
    {
        $disk = Storage::disk('local');
        $uploads = [];
        foreach ($submission->clips as $key => $path) {
            $tmp = 'qaida-audio-uploads/'.uniqid("s{$submission->id}-", true).'.'.pathinfo($path, PATHINFO_EXTENSION);
            $disk->copy($path, $tmp);
            $uploads[$tmp] = $key.'.'.pathinfo($path, PATHINFO_EXTENSION);
        }
        $result = app(QuranDataImporter::class)->importQaidaUploads(
            $submission->source, 'qaida-tutor-'.$submission->id, (string) $submission->source->attribution, $uploads, $actor, $dryRun,
        );
        if (! $dryRun) {
            $submission->forceFill(['published_at' => now()])->save();
        }

        return $result;
    }

    /**
     * With ffmpeg configured: refuse a silent clip, and convert the clip to mp3. Without it the clip stays as recorded.
     */
    private function toMp3(string $path): string
    {
        $ffmpeg = config('lisan.ffmpeg');
        if (blank($ffmpeg)) {
            return $path;
        }
        $disk = Storage::disk('local');
        $in = $disk->path($path);
        $out = preg_replace('/\.[a-z0-9]+$/', '.mp3', $path);

        $probe = Process::timeout(30)->run([$ffmpeg, '-hide_banner', '-i', $in, '-af', 'volumedetect', '-f', 'null', '-']);
        if (preg_match('/max_volume:\s*(-?[\d.]+) dB/', $probe->errorOutput(), $m) && (float) $m[1] < -50) {
            $disk->delete($path);
            throw ValidationException::withMessages(['clip' => __('We heard nothing. Check that the right microphone is chosen and not muted (Windows sound settings, and the microphone icon in the address bar), then record again.')]);
        }
        if ($out === $path) {
            return $path;
        }
        $result = Process::timeout(60)->run([$ffmpeg, '-hide_banner', '-y', '-i', $in, '-vn', '-ac', '1', '-ar', '44100', '-b:a', '96k', $disk->path($out)]);
        if (! $result->successful() || ! $disk->exists($out)) {
            return $path; // keep the original rather than lose the recording
        }
        $disk->delete($path);

        return $out;
    }

    private function extension(UploadedFile $clip): string
    {
        $mime = (string) $clip->getMimeType();
        $ext = match (true) {
            str_contains($mime, 'webm') => 'webm',
            str_contains($mime, 'mp4'), str_contains($mime, 'm4a'), str_contains($mime, 'aac') => 'm4a',
            str_contains($mime, 'mpeg') => 'mp3',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'wav') => 'wav',
            default => strtolower($clip->getClientOriginalExtension()),
        };
        if (! in_array($ext, self::EXTENSIONS, true)) {
            throw ValidationException::withMessages(['clip' => __('That is not an audio recording.')]);
        }

        return $ext;
    }

    private function assertTutor(User $user): void
    {
        abort_unless($user->isTutor(), 403);
    }
}
