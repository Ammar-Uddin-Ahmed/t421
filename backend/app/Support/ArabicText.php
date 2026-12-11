<?php

namespace App\Support;

use App\Models\User;

/**
 * Reading aids for Arabic learning text (F-044, F-045). Never applied to Quran text: the Quran reader shows its source
 * text as published, with its checksum (F-001).
 */
class ArabicText
{
    /** Harakat, tanween, shadda, sukun, dagger alif, and the Quranic annotation marks used in learning text. */
    private const TASHKEEL = '/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

    public static function stripTashkeel(string $text): string
    {
        return (string) preg_replace(self::TASHKEEL, '', $text);
    }

    public static function hasTashkeel(string $text): bool
    {
        return preg_match(self::TASHKEEL, $text) === 1;
    }

    /** The phrase as this learner chose to read it: with or without vowel marks. Guests and staff see it as written. */
    public static function forReader(?string $text, ?User $user): ?string
    {
        if ($text === null) {
            return null;
        }

        return ($user?->studentProfile?->show_tashkeel ?? true) ? $text : self::stripTashkeel($text);
    }

    /** The transliteration, or null when the learner hid it. */
    public static function transliterationFor(?string $transliteration, ?User $user): ?string
    {
        return ($user?->studentProfile?->show_transliteration ?? true) ? $transliteration : null;
    }
}
