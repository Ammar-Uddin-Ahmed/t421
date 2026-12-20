<?php

namespace App\Support;

/**
 * Qaida pathway (F-013): the steps of a beginner's reading primer, built from the Arabic alphabet (F-033) and the
 * vowel signs. Letter forms and syllables are language data, not religious content. Audio comes only from an approved
 * recitation source, so none is offered here.
 */
final class Qaida
{
    private const FATHA = "\u{064E}";

    private const KASRA = "\u{0650}";

    private const DAMMA = "\u{064F}";

    /**
     * Each item has a stable key, "<step>.<nn>" (1-based, in the established order), that approved audio is matched to.
     *
     * @return list<array{key: string, title: string, intro: string, items: list<array{key: string, text: string, label: string}>}>
     */
    public static function lessons(): array
    {
        return array_map(fn (array $lesson): array => [
            ...$lesson,
            'items' => array_map(fn (array $item, int $i): array => ['key' => sprintf('%s.%02d', $lesson['key'], $i + 1), ...$item], $lesson['items'], array_keys($lesson['items'])),
        ], self::steps());
    }

    /** Every item key, in order. @return list<string> */
    public static function itemKeys(): array
    {
        return array_merge(...array_map(fn (array $l): array => array_column($l['items'], 'key'), self::lessons()));
    }

    /** @return list<array{key: string, title: string, intro: string, items: list<array{text: string, label: string}>}> */
    private static function steps(): array
    {
        $letters = ArabicAlphabet::letters();
        // Alif carries no vowel of its own, so the syllable steps start at ba.
        $voweled = array_values(array_filter($letters, fn (array $l): bool => $l['letter'] !== 'ا'));
        $t = fn (string $key): string => __("quran_study.qaida_steps.{$key}");

        return [
            [
                'key' => 'letters',
                'title' => $t('letters'),
                'intro' => $t('letters_intro'),
                'items' => array_map(fn (array $l): array => ['text' => $l['letter'], 'label' => $l['name_en'].' · '.$l['name_ar']], $letters),
            ],
            [
                'key' => 'forms',
                'title' => $t('forms'),
                'intro' => $t('forms_intro'),
                'items' => array_map(fn (array $l): array => ['text' => implode(' ', [$l['forms']['isolated'], $l['forms']['initial'], $l['forms']['medial'], $l['forms']['final']]), 'label' => $l['name_en']], $letters),
            ],
            [
                'key' => 'short_vowels',
                'title' => $t('short_vowels'),
                'intro' => $t('short_vowels_intro'),
                'items' => array_map(fn (array $l): array => ['text' => $l['letter'].self::FATHA.' '.$l['letter'].self::KASRA.' '.$l['letter'].self::DAMMA, 'label' => $l['name_en']], $voweled),
            ],
            [
                'key' => 'tanween',
                'title' => $t('tanween'),
                'intro' => $t('tanween_intro'),
                'items' => array_map(fn (array $l): array => ['text' => $l['letter']."\u{064B} ".$l['letter']."\u{064D} ".$l['letter']."\u{064C}", 'label' => $l['name_en']], $voweled),
            ],
            [
                'key' => 'sukun',
                'title' => $t('sukun'),
                'intro' => $t('sukun_intro'),
                'items' => array_map(fn (array $l): array => ['text' => 'أَ'.$l['letter']."\u{0652}".' إِ'.$l['letter']."\u{0652}".' أُ'.$l['letter']."\u{0652}", 'label' => $l['name_en']], $voweled),
            ],
            [
                'key' => 'shadda',
                'title' => $t('shadda'),
                'intro' => $t('shadda_intro'),
                'items' => array_map(fn (array $l): array => ['text' => 'أَ'.$l['letter']."\u{0651}".self::FATHA.' إِ'.$l['letter']."\u{0651}".self::KASRA.' أُ'.$l['letter']."\u{0651}".self::DAMMA, 'label' => $l['name_en']], $voweled),
            ],
            [
                'key' => 'madd',
                'title' => $t('madd'),
                'intro' => $t('madd_intro'),
                'items' => array_map(fn (array $l): array => ['text' => $l['letter'].self::FATHA.'ا '.$l['letter'].self::KASRA.'ي '.$l['letter'].self::DAMMA.'و', 'label' => $l['name_en']], $voweled),
            ],
        ];
    }
}
