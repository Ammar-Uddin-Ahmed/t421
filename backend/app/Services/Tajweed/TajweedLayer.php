<?php

namespace App\Services\Tajweed;

use App\Enums\QuranDataKind;
use App\Models\ContentSource;
use App\Models\QuranEdition;
use App\Services\Features;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decides which tajweed colours, if any, a learner sees (F-004). In order: nothing while the tajweed_colours flag is off;
 * an approved and licensed tajweed annotation edition when one exists; otherwise this engine's output, but only when the
 * board approved the current engine version as a source (kind "tajweed_engine", edition = the configured version, by
 * resolution). Until then the status is "pending_review" and no colours are sent.
 */
class TajweedLayer
{
    public function __construct(private Features $features, private TajweedEngine $engine) {}

    /**
     * @return array{status: string, source: ?array<string, mixed>} status: off | approved_source | approved_engine | pending_review
     */
    public function status(): array
    {
        if (! $this->features->enabled('tajweed_colours')) {
            return ['status' => 'off', 'source' => null];
        }
        $edition = $this->annotationEdition();
        if ($edition !== null) {
            return ['status' => 'approved_source', 'source' => $edition->toPublicArray()];
        }
        $engine = $this->approvedEngine();
        if ($engine !== null) {
            return ['status' => 'approved_engine', 'source' => ['name' => $engine->name, 'edition' => $engine->edition, 'attribution' => $engine->attribution]];
        }

        return ['status' => 'pending_review', 'source' => null];
    }

    /**
     * Coloured pieces per ayah, keyed "surah:ayah", or an empty array when no colours may be shown.
     *
     * @param  Collection<int, object{surah: int, ayah: int, text: string}>  $ayat
     * @return array<string, list<array{text: string, rule: ?string}>>
     */
    public function segmentsFor(Collection $ayat): array
    {
        $status = $this->status()['status'];
        if (! in_array($status, ['approved_source', 'approved_engine'], true) || $ayat->isEmpty()) {
            return [];
        }

        $out = [];
        if ($status === 'approved_source') {
            $edition = $this->annotationEdition();
            $marks = DB::table('quran_tajweed_marks')->where('quran_edition_id', $edition->id)
                ->where('surah', $ayat->first()->surah)->whereIn('ayah', $ayat->pluck('ayah'))
                ->get(['ayah', 'start', 'length', 'rule'])->groupBy('ayah');
            foreach ($ayat as $a) {
                $list = ($marks[$a->ayah] ?? collect())->map(fn ($m): array => ['start' => (int) $m->start, 'length' => (int) $m->length, 'rule' => $m->rule])->values()->all();
                $out["{$a->surah}:{$a->ayah}"] = $this->engine->segments($a->text, $list);
            }

            return $out;
        }

        foreach ($ayat as $a) {
            $out["{$a->surah}:{$a->ayah}"] = $this->engine->segments($a->text);
        }

        return $out;
    }

    private function annotationEdition(): ?QuranEdition
    {
        return QuranEdition::query()->usable(QuranDataKind::TajweedAnnotation)->with('source')->latest('imported_at')->first();
    }

    private function approvedEngine(): ?ContentSource
    {
        return ContentSource::query()
            ->where('kind', QuranDataKind::TajweedEngine->value)
            ->where('edition', config('quran_study.tajweed_engine_version'))
            ->get()
            ->first(fn (ContentSource $s): bool => $s->isUsable());
    }
}
