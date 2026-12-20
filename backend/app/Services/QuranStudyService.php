<?php

namespace App\Services;

use App\Enums\ContentArea;
use App\Enums\QuranDataKind;
use App\Models\ContentItem;
use App\Models\QuranAyah;
use App\Models\QuranEdition;
use App\Models\QuranSurah;
use App\Models\User;
use App\Services\Tajweed\TajweedLayer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reading and study data for the Quran app, shared by the API and the Quran website. Quran text comes only from the
 * Tanzil import; every other kind of data comes only from an edition whose source is board-approved and licensed
 * (owner decision 6). When there is none the answer is empty with available = false, and screens say so.
 */
class QuranStudyService
{
    public function __construct(private TajweedLayer $tajweed, private Features $features) {}

    /**
     * F-001: where every piece of data comes from.
     *
     * @return array{text: array{name: string, url: string, licence: string, version: ?string, checksum: ?string, credit: string, riwaya: string, script: string}, editions: list<array<string, mixed>>, tajweed: array{status: string, source: ?array<string, mixed>}}
     */
    public function sources(): array
    {
        $row = QuranAyah::query()->first(['source_version', 'file_checksum']);

        return [
            'text' => [
                'name' => (string) config('quran.source.name'),
                'url' => (string) config('quran.source.url'),
                'licence' => (string) config('quran.source.license'),
                'version' => $row?->source_version,
                'checksum' => $row?->file_checksum,
                'credit' => (string) config('quran.credit_line'),
                'riwaya' => 'hafs',
                'script' => 'uthmani',
            ],
            'editions' => QuranEdition::query()->usable()->with('source')->orderBy('kind')->orderBy('name')->get()
                ->map(fn (QuranEdition $e): array => ['kind' => $e->kind->value, ...$e->toPublicArray()])->all(),
            'tajweed' => $this->tajweed->status(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function editions(QuranDataKind $kind): array
    {
        return QuranEdition::query()->usable($kind)->with('source')->orderBy('name')->get()
            ->map(fn (QuranEdition $e): array => $e->toPublicArray())->all();
    }

    public function edition(QuranDataKind $kind, ?string $code): ?QuranEdition
    {
        return QuranEdition::query()->usable($kind)->with('source')
            ->when($code, fn ($q) => $q->where('code', $code))->orderBy('name')->first();
    }

    /**
     * F-002: scripts and riwayat. The Tanzil Hafs Uthmani text is always there; others only from approved editions.
     *
     * @return list<array{code: string, name: string, riwaya: string, script: string, default: bool}>
     */
    public function riwayat(): array
    {
        $list = [['code' => 'tanzil-uthmani', 'name' => 'Hafs, Uthmani script (Tanzil)', 'riwaya' => 'hafs', 'script' => 'uthmani', 'default' => true]];
        foreach (QuranEdition::query()->usable(QuranDataKind::RiwayaText)->orderBy('name')->get() as $e) {
            $list[] = ['code' => $e->code, 'name' => $e->name, 'riwaya' => (string) $e->riwaya, 'script' => (string) $e->script, 'default' => false];
        }

        return $list;
    }

    /**
     * Verses with whatever study layers are available (F-002, F-004, F-005, F-007, F-011, F-012).
     *
     * @param  array{translation?: ?string, riwaya?: ?string, words?: bool}  $options
     * @return array<string, mixed>
     */
    public function verses(int $surah, int $from, int $to, array $options = [], ?User $user = null): array
    {
        $ayat = QuranAyah::query()->where('surah', $surah)->whereBetween('ayah', [$from, $to])->orderBy('ayah')->get(['surah', 'ayah', 'text', 'bismillah']);

        $riwaya = filled($options['riwaya'] ?? null) && $options['riwaya'] !== 'tanzil-uthmani' ? $this->edition(QuranDataKind::RiwayaText, $options['riwaya']) : null;
        $riwayaText = $riwaya ? DB::table('quran_riwaya_ayat')->where('quran_edition_id', $riwaya->id)->where('surah', $surah)->whereBetween('ayah', [$from, $to])->pluck('text', 'ayah') : collect();

        $translation = $this->edition(QuranDataKind::Translation, $options['translation'] ?? null);
        $translated = $translation ? DB::table('quran_translations')->where('quran_edition_id', $translation->id)->where('surah', $surah)->whereBetween('ayah', [$from, $to])->get(['ayah', 'text', 'footnotes'])->keyBy('ayah') : collect();

        $wordEdition = ($options['words'] ?? false) ? $this->edition(QuranDataKind::WordByWord, null) : null;
        $words = $wordEdition ? DB::table('quran_words')->where('quran_edition_id', $wordEdition->id)->where('surah', $surah)->whereBetween('ayah', [$from, $to])->orderBy('position')->get()->groupBy('ayah') : collect();

        // Tajweed colours follow the Tanzil text; they are not applied to another riwaya's text.
        $colours = $riwaya ? [] : $this->tajweed->segmentsFor($ayat);
        $bookmarks = $user ? DB::table('quran_bookmarks')->where('user_id', $user->id)->where('surah', $surah)->whereBetween('ayah', [$from, $to])->pluck('ayah')->all() : [];
        $explained = $this->explainedAyat($surah, $from, $to, $user);

        $meta = QuranSurah::query()->where('surah', $surah)->first();

        return [
            'surah' => $meta ? ['surah' => $meta->surah, 'ayah_count' => $meta->ayah_count, 'name_ar' => $meta->name_ar, 'name_en' => $meta->name_en, 'name_transliteration' => $meta->name_transliteration] : null,
            'verses' => $ayat->map(fn (QuranAyah $a): array => [
                'surah' => $a->surah,
                'ayah' => $a->ayah,
                'text' => $riwayaText[$a->ayah] ?? $a->text,
                'bismillah' => $riwaya ? null : $a->bismillah,
                'translation' => $translated[$a->ayah]->text ?? null,
                'translation_footnotes' => $translated[$a->ayah]->footnotes ?? null,
                'words' => ($words[$a->ayah] ?? collect())->map(fn ($w): array => ['position' => (int) $w->position, 'text_ar' => $w->text_ar, 'transliteration' => $w->transliteration, 'meaning' => $w->meaning, 'root' => $w->root, 'lemma' => $w->lemma, 'grammar' => $w->grammar])->values()->all(),
                'tajweed' => $colours["{$a->surah}:{$a->ayah}"] ?? null,
                'bookmarked' => in_array($a->ayah, $bookmarks, true),
                'has_kids_explanation' => in_array($a->ayah, $explained, true),
            ])->all(),
            'layers' => [
                'riwaya' => $riwaya?->toPublicArray(),
                'translation' => $translation?->toPublicArray(),
                'words' => $wordEdition?->toPublicArray(),
                'tajweed' => $riwaya ? ['status' => 'not_for_this_riwaya', 'source' => null] : $this->tajweed->status(),
            ],
            'text_source' => ['name' => config('quran.source.name'), 'credit' => config('quran.credit_line')],
        ];
    }

    /**
     * F-006: tafsir for one ayah at the chosen level, with its named author.
     *
     * @return array{available: bool, edition: ?array<string, mixed>, level: string, levels: list<string>, entries: list<array{ayah_from: int, ayah_to: int, text: string}>, editions: list<array<string, mixed>>}
     */
    public function tafsir(int $surah, int $ayah, ?string $code, string $level): array
    {
        $edition = $this->edition(QuranDataKind::Tafsir, $code);
        $entries = $edition ? DB::table('quran_tafsir_entries')->where('quran_edition_id', $edition->id)->where('surah', $surah)
            ->where('ayah_from', '<=', $ayah)->where('ayah_to', '>=', $ayah) : null;
        $levels = $entries ? (clone $entries)->distinct()->orderBy('level')->pluck('level')->all() : [];

        return [
            'available' => $edition !== null,
            'edition' => $edition?->toPublicArray(),
            'level' => $level,
            'levels' => $levels,
            'entries' => $entries ? $entries->where('level', $level)->orderBy('ayah_from')->get(['ayah_from', 'ayah_to', 'text'])
                ->map(fn ($e): array => ['ayah_from' => (int) $e->ayah_from, 'ayah_to' => (int) $e->ayah_to, 'text' => $e->text])->all() : [],
            'editions' => $this->editions(QuranDataKind::Tafsir),
        ];
    }

    /**
     * F-008, F-009: the audio files for a range, with the repeat count the player should use (1 to repeat_max).
     *
     * @return array{available: bool, reciter: ?array<string, mixed>, repeat: int, files: list<array{surah: int, ayah: int, url: string, duration_ms: ?int}>, reciters: list<array<string, mixed>>}
     */
    public function recitation(int $surah, int $from, int $to, ?string $code, int $repeat): array
    {
        $edition = $this->edition(QuranDataKind::Recitation, $code);

        return [
            'available' => $edition !== null,
            'reciter' => $edition?->toPublicArray(),
            'repeat' => max(1, min((int) config('quran_study.repeat_max'), $repeat)),
            'files' => $edition ? DB::table('quran_recitation_files')->where('quran_edition_id', $edition->id)->where('surah', $surah)
                ->whereBetween('ayah', [$from, $to])->orderBy('ayah')->get()
                ->map(fn ($f): array => ['surah' => (int) $f->surah, 'ayah' => (int) $f->ayah, 'url' => $f->url, 'duration_ms' => $f->duration_ms !== null ? (int) $f->duration_ms : null])->all() : [],
            'reciters' => $this->editions(QuranDataKind::Recitation),
        ];
    }

    /**
     * F-003: one mushaf page from an approved layout; the text is the Tanzil text of the ayat on the page.
     *
     * @return array{available: bool, layout: ?array<string, mixed>, page: int, pages: int, segments: list<array{surah: int, ayah_from: int, ayah_to: int, verses: list<array{ayah: int, text: string, bismillah: ?string}>}>}
     */
    public function page(int $page, ?string $code): array
    {
        $edition = $this->edition(QuranDataKind::MushafLayout, $code);
        $segments = [];
        if ($edition) {
            foreach (DB::table('quran_mushaf_pages')->where('quran_edition_id', $edition->id)->where('page', $page)->orderBy('id')->get() as $s) {
                $segments[] = [
                    'surah' => (int) $s->surah,
                    'ayah_from' => (int) $s->ayah_from,
                    'ayah_to' => (int) $s->ayah_to,
                    'verses' => QuranAyah::query()->where('surah', $s->surah)->whereBetween('ayah', [$s->ayah_from, $s->ayah_to])->orderBy('ayah')->get(['ayah', 'text', 'bismillah'])
                        ->map(fn (QuranAyah $a): array => ['ayah' => $a->ayah, 'text' => $a->text, 'bismillah' => $a->bismillah])->all(),
                ];
            }
        }

        return [
            'available' => $edition !== null,
            'layout' => $edition?->toPublicArray(),
            'page' => $page,
            'pages' => $edition ? (int) DB::table('quran_mushaf_pages')->where('quran_edition_id', $edition->id)->max('page') : 0,
            'segments' => $segments,
        ];
    }

    /**
     * F-011: published explanations for children that cover one ayah (board content, scholar-approved).
     *
     * @return list<array{id: int, title: string, body: string, audience: string, source_locator: ?string}>
     */
    public function kidsExplanations(int $surah, int $ayah, ?User $user): array
    {
        return $this->explanationItems($surah, $ayah, $ayah, $user)
            ->map(fn (ContentItem $i): array => [
                'id' => $i->id,
                'title' => $this->localised($i->title_en, $i->title_ar),
                'body' => $this->localised($i->body['en'] ?? '', $i->body['ar'] ?? null),
                'audience' => $i->audience,
                'source_locator' => $i->source_locator,
            ])->values()->all();
    }

    /**
     * F-023: published duas and adhkar, each with its source citation.
     *
     * @return list<array{id: int, title: string, arabic: string, meaning: string, citation: ?string, source: ?string}>
     */
    public function adhkar(?User $user): array
    {
        if (! $this->features->enabled('religious_content')) {
            return [];
        }

        return ContentItem::query()->published()->where('area', ContentArea::DuaAdhkar)
            ->whereIn('audience', $this->audiences($user))->where(fn ($q) => $q->whereNull('app')->orWhere('app', 'quran'))
            ->with('source')->orderBy('title_en')->get()
            ->map(fn (ContentItem $i): array => [
                'id' => $i->id,
                'title' => $this->localised($i->title_en, $i->title_ar),
                'arabic' => (string) ($i->body['ar'] ?? ''),
                'meaning' => $this->localised($i->body['en'] ?? '', null),
                'citation' => $i->source_locator,
                'source' => $i->source?->attribution,
            ])->all();
    }

    /** @return list<int> ayat in the range that have a published explanation for children */
    private function explainedAyat(int $surah, int $from, int $to, ?User $user): array
    {
        $covered = [];
        foreach ($this->explanationItems($surah, $from, $to, $user) as $item) {
            [$a, $b] = $this->locatorRange((string) $item->source_locator);
            for ($n = max($a, $from); $n <= min($b, $to); $n++) {
                $covered[] = $n;
            }
        }

        return array_values(array_unique($covered));
    }

    /** @return Collection<int, ContentItem> */
    private function explanationItems(int $surah, int $from, int $to, ?User $user): Collection
    {
        if (! $this->features->enabled('religious_content')) {
            return collect();
        }

        return ContentItem::query()->published()->where('area', ContentArea::KidsExplanation)
            ->where('source_locator', 'like', "{$surah}:%")->get()
            ->filter(function (ContentItem $i) use ($from, $to): bool {
                [$a, $b] = $this->locatorRange((string) $i->source_locator);

                return $a <= $to && $b >= $from;
            })->values();
    }

    /** "2:5" or "2:5-7" to [5, 5] or [5, 7]; anything else to an empty range. */
    private function locatorRange(string $locator): array
    {
        if (! preg_match('/^\d{1,3}:(\d{1,3})(?:-(\d{1,3}))?$/', trim($locator), $m)) {
            return [1, 0];
        }

        return [(int) $m[1], (int) ($m[2] ?? $m[1])];
    }

    /** @return list<string> */
    private function audiences(?User $user): array
    {
        return $user?->isMinor() ? ['all', 'kids'] : ['all', 'kids', 'teens', 'adults'];
    }

    private function localised(string $en, ?string $ar): string
    {
        return app()->getLocale() === 'ar' && filled($ar) ? (string) $ar : $en;
    }
}
