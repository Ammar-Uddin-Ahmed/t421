<?php

namespace App\Services\Speech;

/**
 * Voice-first navigation (F-065): a small, fixed command set read from a transcript. Anything else is "not understood"
 * (the apps then say which commands exist). English and Arabic.
 */
class VoiceCommandParser
{
    /** @var array<string, list<string>> command => phrases (both sides go through SpokenTextAligner::key) */
    public const COMMANDS = [
        'open_lessons' => ['open lessons', 'lessons', 'my lessons', 'open my lessons', 'افتح الدروس', 'الدروس', 'دروسي', 'افتح دروسي'],
        'next' => ['next', 'next one', 'go next', 'التالي', 'بعده', 'اللي بعده'],
        'repeat' => ['repeat', 'again', 'say again', 'play again', 'أعد', 'كرر', 'مرة أخرى', 'إعادة'],
        'home' => ['home', 'go home', 'الرئيسية', 'الصفحة الرئيسية'],
    ];

    public function parse(string $transcript): ?string
    {
        $said = $this->normalise($transcript);
        if ($said === '') {
            return null;
        }

        foreach (self::COMMANDS as $command => $phrases) {
            foreach ($phrases as $phrase) {
                if ($said === $this->normalise($phrase)) {
                    return $command;
                }
            }
        }
        foreach (self::COMMANDS as $command => $phrases) {
            foreach ($phrases as $phrase) {
                if (str_contains(' '.$said.' ', ' '.$this->normalise($phrase).' ')) {
                    return $command;
                }
            }
        }

        return null;
    }

    private function normalise(string $text): string
    {
        $words = array_filter(array_map(
            fn (string $word): string => SpokenTextAligner::key($word),
            preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [],
        ), fn (string $word): bool => $word !== '');

        return implode(' ', $words);
    }
}
