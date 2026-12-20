<?php

namespace App\Providers;

use App\Services\Speech\FakeSpeechToText;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\WhisperSpeechToText;
use Illuminate\Support\ServiceProvider;

/** Speech-to-text driver (lisan.speech.driver): "whisper" (OpenAI, live) or "fake" (tests and e2e: no network). */
class SpeechServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SpeechToText::class, fn (): SpeechToText => config('lisan.speech.driver') === 'fake'
            ? new FakeSpeechToText
            : new WhisperSpeechToText);
    }
}
