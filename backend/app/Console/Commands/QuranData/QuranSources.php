<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;
use App\Models\ContentSource;
use App\Models\QuranEdition;
use Illuminate\Console\Command;

/** The Quran data-source licence register (F-001): every Quran data source, whether it may be used, and what is imported. */
class QuranSources extends Command
{
    protected $signature = 'quran:sources';

    protected $description = 'List Quran data sources with their board approval, written licence and imported editions';

    public function handle(): int
    {
        $kinds = array_map(fn (QuranDataKind $k): string => $k->value, QuranDataKind::cases());
        $sources = ContentSource::query()->whereIn('kind', [...$kinds, 'quran_text'])->with('resolution')->orderBy('kind')->get();
        $editions = QuranEdition::query()->get()->groupBy('content_source_id');

        $this->line('Quran text: '.config('quran.credit_line').' (verified by SHA-256 on import, quran:import).');
        if ($sources->isEmpty()) {
            $this->warn('No Quran data sources are registered. Nothing but the Tanzil text can be shown.');

            return self::SUCCESS;
        }

        $this->table(['#', 'Kind', 'Name', 'Board resolution', 'Licence in writing', 'Usable', 'Checksum', 'Editions'], $sources->map(fn (ContentSource $s): array => [
            $s->id,
            $s->kind,
            $s->name.($s->author ? " ({$s->author})" : ''),
            $s->resolution?->reference ?? '-',
            $s->licence_confirmed_at ? ($s->licence_reference ?? 'yes') : 'no',
            $s->isUsable() ? 'yes' : 'NO',
            $s->checksum ? substr($s->checksum, 0, 12).'...' : '-',
            ($editions[$s->id] ?? collect())->map(fn (QuranEdition $e): string => "{$e->code} ({$e->row_count})")->implode(', ') ?: '-',
        ])->all());

        return self::SUCCESS;
    }
}
