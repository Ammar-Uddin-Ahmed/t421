<?php

namespace App\Services;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Illuminate\Support\Facades\Schema;

/**
 * One ayah per calendar day, taken verbatim from the imported Tanzil text (never sample text), or null when the Quran
 * text has not been imported. The choice is deterministic (day of year) so every visitor sees the same verse.
 * NEEDS SCHOLARLY REVIEW before release: the selection is unreviewed and no translation is shown (none is imported).
 */
class VerseOfTheDay
{
    /** @return array{text: string, surah: int, ayah: int, surah_name: ?string, credit: string}|null */
    public function today(): ?array
    {
        // Off until the scholarly board approves a verse list (owner, 9 Dec 2026): a random pick can land on any verse.
        if (! app(Features::class)->enabled('verse_of_the_day') || ! Schema::hasTable('quran_ayat')) {
            return null;
        }

        $count = QuranAyah::query()->count();
        if ($count === 0) {
            return null;
        }

        $ayah = QuranAyah::query()->orderBy('id')->skip((now()->dayOfYear * 37 + now()->year) % $count)->first();
        $surah = QuranSurah::query()->where('surah', $ayah->surah)->first();

        return [
            'text' => $ayah->text,
            'surah' => $ayah->surah,
            'ayah' => $ayah->ayah,
            'surah_name' => $surah?->name_transliteration ?? $surah?->name_en,
            'credit' => config('quran.credit_line'),
        ];
    }
}
