<?php

namespace App\Services\Speech;

use Illuminate\Support\Facades\Storage;

/**
 * Transcribes from code, with no network call (tests and the e2e run). The transcript is, in order: $next (set by a
 * test), the text in storage/app/private/speech-fake/transcript.txt (written by an e2e fixture, so it reaches the
 * separate server process), else an empty string. Words are timed half a second apart.
 */
class FakeSpeechToText implements SpeechToText
{
    public const FIXTURE_PATH = 'speech-fake/transcript.txt';

    public static ?string $next = null;

    /** Number of transcriptions made, so tests can prove that nothing was sent. */
    public static int $calls = 0;

    public static function reset(): void
    {
        self::$next = null;
        self::$calls = 0;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function transcribe(string $audio, string $filename, string $language = 'ar', ?string $prompt = null): Transcription
    {
        self::$calls++;
        $disk = Storage::disk('local');
        $text = self::$next ?? ($disk->exists(self::FIXTURE_PATH) ? trim((string) $disk->get(self::FIXTURE_PATH)) : '');

        $words = [];
        foreach (preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            $words[] = ['word' => $word, 'start' => $i * 0.5, 'end' => $i * 0.5 + 0.4];
        }

        return new Transcription($text, $language, count($words) * 0.5, $words);
    }
}
