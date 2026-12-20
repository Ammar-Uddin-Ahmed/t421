<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;
use App\Models\ContentSource;
use App\Models\User;
use App\Services\QuranDataImporter;
use App\Services\QuranImportRefused;
use Illuminate\Console\Command;

/**
 * Base for the `quran:import-*` commands (owner decision 6): one per kind of Quran data. The import is refused unless
 * the content source is approved by a board resolution with its licence confirmed in writing, and the file's SHA-256
 * matches the checksum pinned on the source. Nothing is written when any check fails.
 */
abstract class ImportQuranData extends Command
{
    abstract protected function kind(): QuranDataKind;

    public function handle(QuranDataImporter $importer): int
    {
        $source = ContentSource::query()->find((int) $this->argument('source'));
        if ($source === null) {
            $this->error("No content source #{$this->argument('source')}. Register it first (Admin > Board > Sources).");

            return self::FAILURE;
        }

        $path = (string) $this->argument('file');
        $path = is_file($path) ? $path : base_path($path);
        $actor = $this->option('actor') ? User::query()->where('email', $this->option('actor'))->first() : null;

        try {
            $result = $importer->import($this->kind(), $source, $path, $actor, (bool) $this->option('dry-run'));
        } catch (QuranImportRefused $refused) {
            $this->error('Import refused, nothing written:');
            foreach (array_slice($refused->problems, 0, 30) as $problem) {
                $this->line("  - {$problem}");
            }

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->warn("Dry run: {$result['rows']} rows passed every check. Nothing written. SHA-256 {$result['checksum']}.");

            return self::SUCCESS;
        }
        $this->info("Imported {$result['rows']} rows into edition \"{$result['edition']->code}\" ({$this->kind()->label()}) from source #{$source->id}, SHA-256 {$result['checksum']}.");

        return self::SUCCESS;
    }

    protected function configureSignature(string $name, string $what): void
    {
        $this->signature = "{$name}
            {source : ID of the approved, licensed content source}
            {file : JSON data file}
            {--actor= : Email of the staff member running the import (for the audit log)}
            {--dry-run : Run every check and write nothing}";
        $this->description = "Import {$what} from a board-approved, licensed source (checked, checksummed, one transaction)";
    }
}
