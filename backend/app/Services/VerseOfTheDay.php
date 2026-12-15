<?php

namespace App\Services;

use App\Enums\ContentArea;
use App\Enums\QuranDataKind;
use App\Models\ContentItem;
use App\Models\QuranAyah;
use App\Models\QuranEdition;
use App\Models\QuranSurah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One ayah per calendar day, chosen only from the board's approved list: published "verse of the day" content items
 * (ContentArea::VerseOfTheDay), each a surah:ayah reference that scholars approved and an admin published. The text is
 * always the verbatim Tanzil import, never typed text (ground rule 3). The pick is deterministic (day of year), so every
 * visitor of one site sees the same verse. Null when the flag is off, nothing is approved, or the text is not imported.
 */
class VerseOfTheDay
{
    public function __construct(private AppProfile $profile) {}

    /**
     * @return array{text: string, surah: int, ayah: int, surah_name: ?string, surah_name_ar: ?string, credit: string, content_item_id: int, translations: array<string, array{text: string, name: string, credit: string}>}|null
     */
    public function today(?string $app = null): ?array
    {
        if (! app(Features::class)->enabled('verse_of_the_day') || ! Schema::hasTable('quran_ayat')) {
            return null;
        }

        $app ??= $this->profile->key();
        $approved = ContentItem::query()
            ->published()
            ->where('area', ContentArea::VerseOfTheDay->value)
            ->whereNotNull('source_locator')
            ->where(fn ($query) => $query->whereNull('app')->orWhere('app', $app))
            ->when(app()->isProduction(), fn ($query) => $query->where('is_demo', false))
            ->orderBy('id')
            ->get(['id', 'source_locator']);
        if ($approved->isEmpty()) {
            return null;
        }

        $pick = $approved[(now()->dayOfYear * 37 + now()->year) % $approved->count()];
        [$surahNo, $ayahNo] = array_map('intval', explode(':', $pick->source_locator) + [1 => 0]);
        $ayah = QuranAyah::query()->where('surah', $surahNo)->where('ayah', $ayahNo)->first();
        if ($ayah === null) {
            return null;
        }
        $surah = QuranSurah::query()->where('surah', $surahNo)->first();

        return [
            'text' => $ayah->text,
            'surah' => $ayah->surah,
            'ayah' => $ayah->ayah,
            'surah_name' => $surah?->name_transliteration ?? $surah?->name_en,
            'surah_name_ar' => $surah?->name_ar,
            'credit' => (string) config('quran.credit_line'),
            'content_item_id' => $pick->id,
            'translations' => $this->translations($ayah->surah, $ayah->ayah),
        ];
    }

    /**
     * English and Urdu translation of one verse, from the imported, board-approved translation set for each language
     * (config lisan.verse_translations, else the first approved one). A language without an imported translation is left out.
     *
     * @return array<string, array{text: string, name: string, credit: string}>
     */
    public function translations(int $surah, int $ayah): array
    {
        $translations = [];
        foreach ((array) config('lisan.verse_translations') as $language => $code) {
            $edition = QuranEdition::query()->usable(QuranDataKind::Translation)->with('source')
                ->where('language', $language)
                ->when($code, fn ($query) => $query->where('code', $code))
                ->orderBy('name')
                ->first();
            $text = $edition ? DB::table('quran_translations')->where('quran_edition_id', $edition->id)->where('surah', $surah)->where('ayah', $ayah)->value('text') : null;
            if ($edition && filled($text)) {
                $translations[$language] = ['text' => (string) $text, 'name' => $edition->name, 'credit' => $edition->source->attribution];
            }
        }

        return $translations;
    }
}
