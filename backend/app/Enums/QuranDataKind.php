<?php

namespace App\Enums;

/**
 * Kinds of Quran data that come from an outside source (owner decision 6): each is imported only from a content source
 * the board approved by resolution with a licence confirmed in writing. The value is the content_sources.kind it needs.
 */
enum QuranDataKind: string
{
    case Translation = 'translation';
    case Tafsir = 'tafsir';
    case WordByWord = 'word_by_word';
    case Recitation = 'recitation_audio';
    case MushafLayout = 'mushaf_layout';
    case TajweedAnnotation = 'tajweed_annotation';
    case RiwayaText = 'riwaya_text';

    /** One approved recording per Qaida item (F-013), matched by the item's key in App\Support\Qaida. */
    case QaidaAudio = 'qaida_audio';

    /** A version of the Lisan tajweed rule engine, approved by the board before its colours are shown (F-004). */
    case TajweedEngine = 'tajweed_engine';

    public function label(): string
    {
        return match ($this) {
            self::Translation => 'Quran translation',
            self::Tafsir => 'Tafsir',
            self::WordByWord => 'Word by word, roots and grammar',
            self::Recitation => 'Recitation audio',
            self::MushafLayout => 'Mushaf page layout',
            self::TajweedAnnotation => 'Tajweed annotation',
            self::RiwayaText => 'Riwaya text',
            self::QaidaAudio => 'Qaida letter audio',
            self::TajweedEngine => 'Tajweed rule engine version',
        };
    }

    /** Kinds loaded from a data file by a `quran:import-*` command. */
    public function isImportable(): bool
    {
        return $this !== self::TajweedEngine;
    }

    /** Table the rows of this kind are stored in. */
    public function table(): string
    {
        return match ($this) {
            self::Translation => 'quran_translations',
            self::Tafsir => 'quran_tafsir_entries',
            self::WordByWord => 'quran_words',
            self::Recitation => 'quran_recitation_files',
            self::MushafLayout => 'quran_mushaf_pages',
            self::TajweedAnnotation => 'quran_tajweed_marks',
            self::RiwayaText => 'quran_riwaya_ayat',
            self::QaidaAudio => 'qaida_audio_files',
            self::TajweedEngine => throw new \LogicException('The tajweed engine has no data table.'),
        };
    }

    /** @return array<string, string> kind value => label, for the source register form */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = __($case->label());
        }

        return $options;
    }
}
