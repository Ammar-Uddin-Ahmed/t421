<?php

namespace App\Services\Speech;

/** The text of one recording, with word timings when the service gives them (seconds from the start). */
final class Transcription
{
    /**
     * @param  list<array{word: string, start: float, end: float}>  $words
     */
    public function __construct(
        public readonly string $text,
        public readonly string $language,
        public readonly ?float $durationSeconds = null,
        public readonly array $words = [],
    ) {}
}
