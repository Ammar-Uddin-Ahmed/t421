<?php

namespace App\Services\Speech;

/**
 * Speech-to-text (F-116). Bound in App\Providers\SpeechServiceProvider: WhisperSpeechToText in live environments,
 * FakeSpeechToText for tests and the e2e run (lisan.speech.driver). Shared by the voice features and any other feature
 * that needs a transcript; callers check App\Services\Speech\VoicePolicy first (F-091: who may be sent to the service).
 */
interface SpeechToText
{
    /**
     * @param  string  $audio  the raw audio bytes (webm, m4a, mp3, wav, ogg)
     * @param  string  $filename  a name with the right extension; the service reads the format from it
     * @param  string  $language  ISO 639-1 language of the speech, e.g. "ar" or "en"
     * @param  string|null  $prompt  optional words that are likely to be said (improves spelling)
     *
     * @throws SpeechToTextException when the service is not configured or the call fails
     */
    public function transcribe(string $audio, string $filename, string $language = 'ar', ?string $prompt = null): Transcription;

    /** False when the driver cannot be used (for example no API key). Screens then hide the "check" buttons. */
    public function isConfigured(): bool;
}
