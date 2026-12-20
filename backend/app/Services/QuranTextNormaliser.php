<?php

namespace App\Services;

/**
 * Normalisation FOR MATCHING ONLY (quran:match and tests). Stored Quran text is never normalised.
 *
 * Removes diacritics, Quranic annotation signs (pause marks, sajdah, rub-el-hizb, small letters) and tatweel,
 * folds alef and hamza variants, and collapses whitespace.
 */
class QuranTextNormaliser
{
    public static function normalise(string $text): string
    {
        // Tashkeel, superscript alef, Quranic annotation signs, tatweel, zero-width and bidi marks.
        $text = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{08D3}-\x{08FF}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $text) ?? $text;

        // Alef variants (madda, hamza above, hamza below, wasla) to bare alef; waw/yeh hamza and alef maqsura to waw/yeh.
        $text = strtr($text, [
            "\u{0622}" => "\u{0627}",
            "\u{0623}" => "\u{0627}",
            "\u{0625}" => "\u{0627}",
            "\u{0671}" => "\u{0627}",
            "\u{0624}" => "\u{0648}",
            "\u{0626}" => "\u{064A}",
            "\u{0649}" => "\u{064A}",
            "\u{06CC}" => "\u{064A}",
            "\u{06A9}" => "\u{0643}",
        ]);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
