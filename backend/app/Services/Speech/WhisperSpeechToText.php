<?php

namespace App\Services\Speech;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OpenAI Whisper (POST /v1/audio/transcriptions) through Laravel's HTTP client: no SDK. whisper-1 returns word timings
 * (verbose_json); other transcription models return text only. Audio is sent over HTTPS and not stored by Lisan beyond
 * the voice_recordings retention (F-091).
 */
class WhisperSpeechToText implements SpeechToText
{
    public function isConfigured(): bool
    {
        return filled(config('lisan.speech.openai_api_key'));
    }

    public function transcribe(string $audio, string $filename, string $language = 'ar', ?string $prompt = null): Transcription
    {
        if (! $this->isConfigured()) {
            throw new SpeechToTextException(__('Speech checking is not set up yet.'));
        }

        $model = (string) config('lisan.speech.model');
        $verbose = str_starts_with($model, 'whisper');
        $fields = array_filter([
            'model' => $model,
            'language' => $language,
            'prompt' => $prompt,
            'response_format' => $verbose ? 'verbose_json' : 'json',
            'timestamp_granularities[]' => $verbose ? 'word' : null,
        ], fn ($value): bool => $value !== null && $value !== '');

        try {
            $response = Http::withToken((string) config('lisan.speech.openai_api_key'))
                ->acceptJson()
                ->timeout((int) config('lisan.speech.timeout_seconds'))
                ->attach('file', $audio, $filename)
                ->post(rtrim((string) config('lisan.speech.openai_base_url'), '/').'/audio/transcriptions', $fields);
        } catch (ConnectionException) {
            throw new SpeechToTextException(__('The speech service could not be reached. Please try again.'));
        }

        if (! $response->successful()) {
            Log::warning('Speech service refused a transcription', ['status' => $response->status()]);

            throw new SpeechToTextException(__('The speech service could not read this recording. Please try again.'));
        }

        $words = collect((array) $response->json('words', []))
            ->filter(fn ($word): bool => is_array($word) && isset($word['word']))
            ->map(fn (array $word): array => ['word' => (string) $word['word'], 'start' => (float) ($word['start'] ?? 0), 'end' => (float) ($word['end'] ?? 0)])
            ->values()
            ->all();

        return new Transcription(
            text: trim((string) $response->json('text', '')),
            language: (string) ($response->json('language') ?? $language),
            durationSeconds: $response->json('duration') !== null ? (float) $response->json('duration') : null,
            words: $words,
        );
    }
}
