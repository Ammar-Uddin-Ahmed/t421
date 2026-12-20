<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Religious content areas (brief 5.1). Every area starts empty and switched off; content comes only from board-approved
 * sources or is written by qualified people, and is published only after scholar approval (ground rule 3).
 */
enum ContentArea: string implements HasLabel
{
    case Translation = 'translation';
    case Tafsir = 'tafsir';
    case Recitation = 'recitation';
    case Tajweed = 'tajweed';
    case Hifz = 'hifz';
    case KidsExplanation = 'kids_explanation';
    case ProphetStory = 'prophet_story';

    /** A story told in the Quran (F-050). Retells only approved texts; Quran wording is never typed from memory. */
    case QuranStory = 'quran_story';
    case Hadith = 'hadith';
    case Seerah = 'seerah';
    case Khulafa = 'khulafa';
    case Fiqh = 'fiqh';
    case Worship = 'worship';
    case NewMuslim = 'new_muslim';
    case ComparativeReligion = 'comparative_religion';
    case Aqidah = 'aqidah';
    case Akhlaq = 'akhlaq';

    /** A verse picked for the verse of the day: a reference only (surah:ayah); the text always comes from the Tanzil import. */
    case VerseOfTheDay = 'verse_of_the_day';

    /** A dua or dhikr (F-023), with a source citation per item (a Quran reference, or a hadith collection and number). */
    case DuaAdhkar = 'dua_adhkar';

    public function getLabel(): string
    {
        return __(match ($this) {
            self::Translation => 'Quran translation',
            self::Tafsir => 'Tafsir',
            self::Recitation => 'Recitation audio',
            self::Tajweed => 'Tajweed',
            self::Hifz => 'Hifz',
            self::KidsExplanation => 'Explanation for children',
            self::ProphetStory => 'Story of a prophet',
            self::QuranStory => 'Quranic story',
            self::Hadith => 'Hadith',
            self::Seerah => 'Seerah',
            self::Khulafa => 'Khulafa and Islamic history',
            self::Fiqh => 'Fiqh',
            self::Worship => 'Worship guide',
            self::NewMuslim => 'New-Muslim path',
            self::ComparativeReligion => 'Comparative religion',
            self::Aqidah => 'Beliefs (aqidah)',
            self::Akhlaq => 'Character (akhlaq)',
            self::VerseOfTheDay => 'Verse of the day',
            self::DuaAdhkar => 'Dua or dhikr',
        });
    }

    /** Areas where the four Sunni schools must be shown side by side (owner decision 4, F-058A). */
    public function showsSchools(): bool
    {
        return in_array($this, [self::Fiqh, self::Worship], true);
    }

    /** Areas that may only be loaded from an approved source (not written in-house). */
    public function fromSourceOnly(): bool
    {
        return in_array($this, [self::Translation, self::Tafsir, self::Recitation, self::Hadith], true);
    }

    /** Areas that are always read as a story, one scene at a time. */
    public function isStory(): bool
    {
        return in_array($this, [self::ProphetStory, self::QuranStory], true);
    }

    /** Items that only point at an ayah of the imported Quran text and carry no text of their own. */
    public function isVerseReference(): bool
    {
        return $this === self::VerseOfTheDay;
    }

    /** Specialisation a reviewing scholar must hold for this area. */
    public function specialisation(): string
    {
        return match ($this) {
            self::Translation, self::Tafsir, self::Hifz, self::VerseOfTheDay, self::QuranStory => 'quran',
            self::Recitation, self::Tajweed => 'tajweed',
            self::Hadith, self::DuaAdhkar => 'hadith',
            self::Seerah, self::Khulafa, self::ProphetStory => 'seerah',
            self::Fiqh, self::Worship => 'fiqh',
            self::Aqidah, self::NewMuslim, self::KidsExplanation, self::Akhlaq => 'aqidah',
            self::ComparativeReligion => 'comparative',
        };
    }
}
