<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Models\AuditLog;
use App\Models\ContentSource;
use App\Models\QaidaItemReview;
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
    /** Letter forms sound like the letter itself: they use the Letters recordings, never a take of their own. */
    public const FORMS = 'forms';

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

        $path = $clip->storeAs(self::DIR."/{$tutor->id}", "{$key}-upload-".uniqid().".{$ext}", 'local');
        $path = $this->toMp3($path);

        return $this->store($tutor, $key, $path, $durationMs);
    }

    /**
     * One take for a whole step: the tutor reads the step's items in order with a clear pause after each, and the take is
     * cut at the pauses into one clip per item. Refused (nothing saved) when the number of sounds heard does not match
     * the step, so a clip is never filed under the wrong item. Needs ffmpeg. Letters also fill the letter forms.
     *
     * @return int the number of items saved
     */
    public function saveTake(User $tutor, string $step, UploadedFile $take): int
    {
        $this->assertTutor($tutor);
        $ffmpeg = config('lisan.ffmpeg');
        if (blank($ffmpeg)) {
            throw ValidationException::withMessages(['take' => __('Recording a whole step needs ffmpeg on the server. Record item by item instead.')]);
        }
        $lesson = collect(Qaida::lessons())->firstWhere('key', $step);
        if (! $lesson || $step === self::FORMS) {
            throw ValidationException::withMessages(['take' => __('That Qaida step cannot be recorded in one take.')]);
        }
        $this->extension($take);
        if ($take->getSize() > 50 * 1024 * 1024 || $take->getSize() < 1000) {
            throw ValidationException::withMessages(['take' => __('The recording is empty or too long. Keep one step under ten minutes.')]);
        }

        $disk = Storage::disk('local');
        $work = self::DIR."/{$tutor->id}/take-".uniqid();
        $disk->makeDirectory($work);
        try {
            $wav = $disk->path("{$work}/take.wav");
            $convert = Process::timeout(120)->run([$ffmpeg, '-hide_banner', '-y', '-i', $take->getRealPath(), '-vn', '-ac', '1', '-ar', '44100', '-c:a', 'pcm_s16le', $wav]);
            if (! $convert->successful() || ! is_file($wav)) {
                throw ValidationException::withMessages(['take' => __('That is not an audio recording.')]);
            }
            $segments = $this->speechSegments($ffmpeg, $wav);
            $items = $lesson['items'];
            if (count($segments) !== count($items)) {
                throw ValidationException::withMessages(['take' => count($segments) === 0
                    ? __('We heard nothing. Check that the right microphone is chosen and not muted (Windows sound settings, and the microphone icon in the address bar), then record again.')
                    : __('We heard :heard sounds, but this step has :count items. Record again: say each item\'s sounds together, pause about two seconds after each item, and say nothing else in between.', ['heard' => count($segments), 'count' => count($items)])]);
            }

            foreach ($items as $i => $item) {
                [$from, $to] = $segments[$i];
                $clip = "{$work}/{$item['key']}.mp3";
                $cut = Process::timeout(60)->run([$ffmpeg, '-hide_banner', '-y', '-i', $wav, '-ss', sprintf('%.3f', $from), '-to', sprintf('%.3f', $to),
                    '-ac', '1', '-ar', '44100', '-b:a', '96k', $disk->path($clip)]);
                if (! $cut->successful() || ! $disk->exists($clip)) {
                    throw ValidationException::withMessages(['take' => __('The recording could not be cut. Try again.')]);
                }
                $this->store($tutor, $item['key'], $clip, (int) round(($to - $from) * 1000));
            }

            return count($items);
        } finally {
            $disk->deleteDirectory($work);
        }
    }

    /**
     * Speech between pauses: silence is anything 30 dB under the loudest sound (and never louder than -30 dB) lasting at
     * least 0.9 s, so the short gaps inside an item of several sounds (بَ بِ بُ) never split it. Each sound gets a little padding so no consonant is clipped; blips under 0.12 s are ignored.
     *
     * @return list<array{0: float, 1: float}> [start, end] in seconds
     */
    private function speechSegments(string $ffmpeg, string $wav): array
    {
        $duration = max(0, (filesize($wav) - 44) / (44100 * 2));
        $probe = Process::timeout(60)->run([$ffmpeg, '-hide_banner', '-i', $wav, '-af', 'volumedetect', '-f', 'null', '-']);
        if (! preg_match('/max_volume:\s*(-?[\d.]+) dB/', $probe->errorOutput(), $m) || (float) $m[1] < -50) {
            return [];
        }
        $noise = min(-30.0, max((float) $m[1] - 30, -60.0));
        $detect = Process::timeout(60)->run([$ffmpeg, '-hide_banner', '-i', $wav, '-af', "silencedetect=noise={$noise}dB:d=0.9", '-f', 'null', '-']);
        preg_match_all('/silence_(start|end): (-?[\d.]+)/', $detect->errorOutput(), $all, PREG_SET_ORDER);

        $segments = [];
        $speechFrom = 0.0;
        foreach ($all as [, $kind, $at]) {
            $at = max(0.0, (float) $at);
            if ($kind === 'start') {
                $segments[] = [$speechFrom, $at];
            } else {
                $speechFrom = $at;
            }
        }
        if (($all === [] || end($all)[1] === 'end') && $duration - $speechFrom > 0) {
            $segments[] = [$speechFrom, $duration];
        }

        $segments = array_values(array_filter($segments, fn (array $s): bool => $s[1] - $s[0] >= 0.12));

        return array_map(fn (array $s): array => [max(0.0, $s[0] - 0.15), min($duration, $s[1] + 0.2)], $segments);
    }

    /** Keep a clip as the tutor's recording of an item, replacing the old one; a letter also becomes its forms item. */
    private function store(User $tutor, string $key, string $path, ?int $durationMs): QaidaRecording
    {
        $disk = Storage::disk('local');
        $final = self::DIR."/{$tutor->id}/{$key}-".now()->format('YmdHis').'-'.substr(uniqid(), -5).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $disk->move($path, $final);
        $rec = $this->keep($tutor, $key, $final, $durationMs);

        if (str_starts_with($key, 'letters.')) {
            $form = self::FORMS.substr($key, strlen('letters'));
            if (in_array($form, Qaida::itemKeys(), true)) {
                $copy = preg_replace('/^(.*\/)letters\./', '$1'.self::FORMS.'.', $final);
                $disk->copy($final, $copy);
                $this->keep($tutor, $form, $copy, $durationMs);
            }
        }

        return $rec;
    }

    private function keep(User $tutor, string $key, string $path, ?int $durationMs): QaidaRecording
    {
        $existing = QaidaRecording::query()->where('tutor_id', $tutor->id)->where('item_key', $key)->first();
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
     * Propose a set made by a computer voice: one audio file per Qaida item in a folder, each named after its item key
     * (letters.02.mp3). Letter forms take the Letters sounds. Scholars then mark every item, exactly as for a tutor's set.
     *
     * @param  array{attribution: string, licence: string}  $credit
     */
    public function submitGenerated(string $folder, string $voice, array $credit, ?User $actor = null): QaidaRecordingSubmission
    {
        $known = array_flip(Qaida::itemKeys());
        $files = [];
        foreach (glob(rtrim($folder, '/\\').'/*') ?: [] as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $key = pathinfo($file, PATHINFO_FILENAME);
            if (isset($known[$key]) && in_array($ext, self::EXTENSIONS, true) && filesize($file) > 1000) {
                $files[$key] = $file;
            }
        }
        foreach ($files as $key => $file) {
            $form = preg_replace('/^letters\./', self::FORMS.'.', $key);
            if ($form !== $key && isset($known[$form]) && ! isset($files[$form])) {
                $files[$form] = $file;
            }
        }
        if ($files === []) {
            throw ValidationException::withMessages(['folder' => __('No Qaida audio files found. Name each file after its item, for example letters.02.mp3.')]);
        }

        return DB::transaction(function () use ($files, $voice, $credit, $actor): QaidaRecordingSubmission {
            $source = ContentSource::query()->create([
                'kind' => QuranDataKind::QaidaAudio->value,
                'name' => __('Qaida sounds by computer voice (:voice)', ['voice' => $voice]).' ('.now()->toDateString().')',
                'author' => $voice,
                'attribution' => $credit['attribution'],
                'licence_name' => $credit['licence'],
            ]);
            $submission = QaidaRecordingSubmission::query()->create([
                'tutor_id' => null, 'voice' => $voice, 'content_source_id' => $source->id, 'item_count' => count($files), 'clips' => [],
            ]);
            $disk = Storage::disk('local');
            $clips = [];
            foreach (Qaida::itemKeys() as $key) {
                if (! isset($files[$key])) {
                    continue;
                }
                $path = self::DIR."/submissions/{$submission->id}/{$key}.".strtolower(pathinfo($files[$key], PATHINFO_EXTENSION));
                $disk->put($path, (string) file_get_contents($files[$key]));
                $clips[$key] = $path;
            }
            $submission->forceFill(['clips' => $clips])->save();
            AuditLog::record($actor, 'qaida_recordings.generated_submitted', $source, ['items' => count($clips), 'voice' => $voice]);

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
        $this->assertReviewed($submission);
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

    /**
     * A verified scholar marks one item of a submitted set: pass, minor or fail, with the problems heard and a note for
     * the reader. Marking again replaces the scholar's earlier mark.
     *
     * @param  list<string>  $problems
     */
    public function review(User $scholar, QaidaRecordingSubmission $submission, string $key, string $verdict, array $problems = [], ?string $note = null): QaidaItemReview
    {
        abort_unless($scholar->isScholar() && (bool) $scholar->scholarProfile?->isVerified(), 403);
        if ($submission->published_at !== null) {
            throw ValidationException::withMessages(['review' => __('This set is already published.')]);
        }
        if (! isset($submission->clips[$key]) || ! in_array($verdict, QaidaItemReview::VERDICTS, true)) {
            throw ValidationException::withMessages(['review' => __('Unknown Qaida item or mark.')]);
        }
        $problems = $verdict === 'pass' ? [] : array_values(array_intersect(QaidaItemReview::PROBLEMS, $problems));
        $note = $verdict === 'pass' ? null : (filled($note) ? mb_substr(trim($note), 0, 500) : null);

        return QaidaItemReview::query()->updateOrCreate(
            ['qaida_recording_submission_id' => $submission->id, 'item_key' => $key, 'scholar_id' => $scholar->id],
            ['verdict' => $verdict, 'problems' => $problems, 'note' => $note],
        );
    }

    /**
     * Children hear a set only when a scholar has marked every item and none failed.
     *
     * @throws QuranImportRefused
     */
    private function assertReviewed(QaidaRecordingSubmission $submission): void
    {
        $verdicts = $submission->itemVerdicts();
        $unmarked = array_keys(array_filter($verdicts, fn (array $v): bool => $v['verdict'] === null));
        $failed = array_keys(array_filter($verdicts, fn (array $v): bool => $v['verdict'] === 'fail'));
        $problems = [];
        if ($unmarked !== []) {
            $problems[] = __(':count items are not yet marked by a scholar.', ['count' => count($unmarked)]);
        }
        if ($failed !== []) {
            $problems[] = __(':count items failed the scholar review and must be recorded again: :keys', ['count' => count($failed), 'keys' => implode(', ', array_slice($failed, 0, 10))]);
        }
        if ($problems !== []) {
            throw new QuranImportRefused($problems);
        }
    }

    private function assertTutor(User $user): void
    {
        abort_unless($user->isTutor(), 403);
    }
}
