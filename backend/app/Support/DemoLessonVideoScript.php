<?php

namespace App\Support;

/**
 * The script of a DEMO lesson video (used by `lisan:seed-lesson-demo`, never in production): the slides to draw and
 * the lines a computer voice reads, built only from the lesson's demo data in database/seeders/data/lesson-demo-pro.php
 * (Lisan Pro phrases) or lesson-demo-quran.php (Lisan Quran words and grammar examples; owner decision 2026-12-10).
 * A lesson's optional 'item' ([singular, plural], default phrase/phrases) names what each slide teaches.
 *
 * Slides: introduction, one slide per phrase (Arabic, transliteration, meaning, word by word, tip, Gulf form),
 * review, closing note. Every slide shows that it is a DEMO made with computer voices.
 *
 * @phpstan-type Line array{style: string, text: string, gloss?: string}
 * @phpstan-type Speech array{voice: 'en'|'ar', text: string, rate: float, pause: float}
 * @phpstan-type Slide array{lines: list<Line>, speech: list<Speech>}
 */
class DemoLessonVideoScript
{
    public const DISCLAIMER = 'DEMO video · computer voices · not yet checked by a teacher';

    /** Speaking rate for the slow repeat of each Arabic phrase. */
    public const SLOW = 0.7;

    /**
     * @param  array{focus: array{string, string}, goal: array{string, string}, phrases: list<array{meaning: array{string, string}, tip: ?string, msa: array{string, string, list<array{string, string}>}, gulf?: array{string, string}}>}  $lesson
     * @return array{string, string}
     */
    public static function transcript(array $lesson): array
    {
        $english = [
            'Demo lesson: '.$lesson['focus'][0],
            'Goal: '.$lesson['goal'][0],
        ];
        $arabic = [
            'درس تجريبي: '.$lesson['focus'][1],
            'الهدف: '.$lesson['goal'][1],
        ];

        foreach ($lesson['phrases'] as $index => $phrase) {
            [$text, $transliteration, $words] = $phrase['msa'];
            $english[] = ($index + 1).'. '.$phrase['meaning'][0].' — '.$transliteration;
            $arabic[] = ($index + 1).'ـ '.($phrase['meaning'][1] ?? $phrase['meaning'][0]).' — '.$text.' ('.$transliteration.')';

            if (count($words) > 1) {
                $english[] = 'Word by word: '.implode(', ', array_map(
                    fn (array $word): string => $word[1],
                    $words,
                ));
                $arabic[] = 'كلمة كلمة: '.implode('، ', array_map(
                    fn (array $word): string => $word[0].' — '.$word[1],
                    $words,
                ));
            }
            if (! empty($phrase['tip'])) {
                $english[] = 'Tip: '.$phrase['tip'];
                $arabic[] = 'ملاحظة: '.$phrase['tip'];
            }
        }

        $english[] = 'DEMO CONTENT · computer-generated narration; replace before launch.';
        $arabic[] = 'محتوى تجريبي · سرد مولّد بالحاسوب؛ يُستبدل قبل الإطلاق.';

        return [implode("\n\n", $english), implode("\n\n", $arabic)];
    }

    /**
     * @param  array{focus: array{string, string}, goal: array{string, string}, phrases: list<array{meaning: array{string, string}, tip: ?string, msa: array{string, string, list<array{string, string}>}, gulf?: array{string, string}}>, item?: array{string, string}}  $lesson
     * @return list<Slide>
     */
    public static function slides(array $lesson, string $courseTitle, string $moduleTitle, int $number, int $total): array
    {
        $phrases = $lesson['phrases'];
        $item = $lesson['item'] ?? ['phrase', 'phrases'];
        $slides = [self::introduction($lesson, $courseTitle, $moduleTitle, $number, $total)];

        foreach ($phrases as $index => $phrase) {
            $slides[] = self::phrase($phrase, $index + 1, count($phrases), $item[0]);
        }

        if (count($phrases) > 1) {
            $slides[] = self::review($phrases, $item[0]);
        }

        $slides[] = self::closing($item[1]);

        return $slides;
    }

    /**
     * English narration without Arabic script, which the English voice cannot read: "صباح النور (sabah an-nur)"
     * becomes "sabah an-nur", and any other Arabic is left out.
     */
    public static function speakableEnglish(string $text): string
    {
        $arabic = '[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]';
        $text = preg_replace("/(?:{$arabic}[{$arabic}\\s]*)\\s*\\(([^)]+)\\)/u", '$1', $text) ?? $text;
        $text = preg_replace("/{$arabic}+/u", '', $text) ?? $text;

        return trim(preg_replace('/\s{2,}/u', ' ', $text) ?? $text);
    }

    /**
     * @return Slide
     */
    private static function introduction(array $lesson, string $courseTitle, string $moduleTitle, int $number, int $total): array
    {
        return [
            'lines' => [
                ['style' => 'eyebrow', 'text' => mb_strtoupper($courseTitle)],
                ['style' => 'title', 'text' => $lesson['focus'][0]],
                ['style' => 'arabic', 'text' => $lesson['focus'][1]],
                ['style' => 'muted', 'text' => "{$moduleTitle} · lesson {$number} of {$total}"],
                ['style' => 'body', 'text' => 'Goal: '.$lesson['goal'][0]],
            ],
            'speech' => [
                self::en("Demo lesson. {$lesson['focus'][0]}.", 0.5),
                self::en('Your goal: '.self::speakableEnglish($lesson['goal'][0]), 0.6),
                self::en('This demo video uses computer voices, for testing only.', 0.8),
            ],
        ];
    }

    /**
     * @param  array{meaning: array{string, string}, tip: ?string, msa: array{string, string, list<array{string, string}>}, gulf?: array{string, string}}  $phrase
     * @return Slide
     */
    private static function phrase(array $phrase, int $position, int $count, string $item = 'phrase'): array
    {
        [$text, $transliteration, $words] = $phrase['msa'];

        $lines = [
            ['style' => 'eyebrow', 'text' => mb_strtoupper($item)." {$position} OF {$count}"],
            ['style' => 'arabic-xl', 'text' => $text],
            ['style' => 'transliteration', 'text' => $transliteration],
            ['style' => 'title', 'text' => $phrase['meaning'][0]],
        ];
        foreach ($words as [$word, $gloss]) {
            $lines[] = ['style' => 'word', 'text' => $word, 'gloss' => $gloss];
        }
        if (isset($phrase['gulf'])) {
            $lines[] = ['style' => 'pair', 'text' => $phrase['gulf'][0], 'gloss' => "Gulf Arabic · {$phrase['gulf'][1]}"];
        }
        if (! empty($phrase['tip'])) {
            $lines[] = ['style' => 'muted', 'text' => 'Tip: '.$phrase['tip']];
        }

        $speech = [
            self::en(ucfirst($item)." {$position}. ".self::speakableEnglish($phrase['meaning'][0]), 0.5),
            self::ar($text, 0.8),
            self::en('Listen again, slowly.', 0.3),
            self::ar($text, 0.8, self::SLOW),
        ];
        if (count($words) > 1) {
            $speech[] = self::en('Word by word.', 0.4);
            foreach ($words as [$word, $gloss]) {
                $speech[] = self::ar($word, 0.25, 0.85);
                $speech[] = self::en(self::speakableEnglish($gloss), 0.5);
            }
        }
        if (isset($phrase['gulf'])) {
            $speech[] = self::en('In Gulf Arabic, you will also hear:', 0.3);
            $speech[] = self::ar($phrase['gulf'][0], 0.8);
        }
        if (! empty($phrase['tip'])) {
            $speech[] = self::en('Tip. '.self::speakableEnglish($phrase['tip']), 0.6);
        }
        $speech[] = self::en('Now you say it.', 2.5);
        $speech[] = self::ar($text, 1.0);

        return ['lines' => $lines, 'speech' => $speech];
    }

    /**
     * @param  list<array{meaning: array{string, string}, msa: array{string, string, list<array{string, string}>}}>  $phrases
     * @return Slide
     */
    private static function review(array $phrases, string $item = 'phrase'): array
    {
        $lines = [['style' => 'eyebrow', 'text' => 'REVIEW']];
        $speech = [self::en("Let's review. Say each {$item} in Arabic before you hear it.", 0.6)];

        foreach ($phrases as $phrase) {
            $lines[] = ['style' => 'arabic', 'text' => $phrase['msa'][0]];
            $lines[] = ['style' => 'muted', 'text' => $phrase['meaning'][0]];
            $speech[] = self::en(self::speakableEnglish($phrase['meaning'][0]), 2.0);
            $speech[] = self::ar($phrase['msa'][0], 0.8);
        }

        return ['lines' => $lines, 'speech' => $speech];
    }

    /**
     * @return Slide
     */
    private static function closing(string $items = 'phrases'): array
    {
        return [
            'lines' => [
                ['style' => 'title', 'text' => 'Well done'],
                ['style' => 'body', 'text' => "Practise these {$items} in your weekly live class with your tutor."],
                ['style' => 'muted', 'text' => 'Replace this demo with the real lesson video in Admin › Lessons › Video link.'],
            ],
            'speech' => [
                self::en("Well done. Practise these {$items} in your weekly live class with your tutor.", 1.0),
            ],
        ];
    }

    /** @return Speech */
    private static function en(string $text, float $pause): array
    {
        return ['voice' => 'en', 'text' => $text, 'rate' => 1.0, 'pause' => $pause];
    }

    /** @return Speech */
    private static function ar(string $text, float $pause, float $rate = 1.0): array
    {
        return ['voice' => 'ar', 'text' => $text, 'rate' => $rate, 'pause' => $pause];
    }
}
