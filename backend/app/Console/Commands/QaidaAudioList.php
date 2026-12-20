<?php

namespace App\Console\Commands;

use App\Support\Qaida;
use Illuminate\Console\Command;

/**
 * The recording list for the Qaida teacher (F-013): one row per item, in the established order, with the key the
 * recording must be filed under. Written as a UTF-8 CSV (opens in Excel) or printed.
 */
class QaidaAudioList extends Command
{
    protected $signature = 'qaida:audio-list {file? : Write a CSV here instead of printing}';

    protected $description = 'List every Qaida item to record, with the key its audio file is matched by';

    public function handle(): int
    {
        $rows = [];
        foreach (Qaida::lessons() as $n => $lesson) {
            foreach ($lesson['items'] as $item) {
                $rows[] = [$item['key'], 'Step '.($n + 1).': '.$lesson['title'], $item['text'], $item['label'], $item['key'].'.mp3'];
            }
        }

        $file = $this->argument('file');
        if ($file === null) {
            $this->table(['item_key', 'step', 'text', 'letter', 'file name'], $rows);

            return self::SUCCESS;
        }

        $out = fopen($file, 'w');
        fwrite($out, "\u{FEFF}");
        fputcsv($out, ['item_key', 'step', 'text', 'letter', 'file name']);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        $this->info(count($rows)." items written to {$file}.");

        return self::SUCCESS;
    }
}
