<?php

namespace App\Console\Commands\QuranData;

use App\Models\QuranAyah;
use App\Services\Tajweed\TajweedEngine;
use Illuminate\Console\Command;

/** Shows the tajweed engine's marks for a range so the board's tajweed scholars can review them before approval (F-004). */
class TajweedPreview extends Command
{
    protected $signature = 'quran:tajweed-preview {surah} {from=1} {to?}';

    protected $description = 'Print the tajweed rule engine marks for review by the board (nothing is shown to learners)';

    public function handle(TajweedEngine $engine): int
    {
        $surah = (int) $this->argument('surah');
        $from = (int) $this->argument('from');
        $to = (int) ($this->argument('to') ?? $from);
        $this->line('Engine version '.config('quran_study.tajweed_engine_version').'. Marks need board approval before learners see them.');

        foreach (QuranAyah::query()->where('surah', $surah)->whereBetween('ayah', [$from, $to])->orderBy('ayah')->get() as $ayah) {
            $this->info("{$surah}:{$ayah->ayah}");
            foreach ($engine->marks($ayah->text) as $mark) {
                $this->line(sprintf('  %-16s at %3d: %s', $mark['rule'], $mark['start'], mb_substr($ayah->text, $mark['start'], $mark['length'])));
            }
        }

        return self::SUCCESS;
    }
}
