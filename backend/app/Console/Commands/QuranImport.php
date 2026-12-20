<?php

namespace App\Console\Commands;

use App\Services\QuranImporter;
use App\Services\QuranXmlParser;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Imports the Tanzil Quran text (XML) and surah metadata. Text is stored verbatim. See database/data/quran/README.md.
 */
class QuranImport extends Command
{
    protected $signature = 'quran:import
        {--file=database/data/quran/quran-uthmani.xml : Tanzil text XML}
        {--meta=database/data/quran/quran-data.xml : Tanzil quran-data.xml metadata}
        {--checksum= : Path to the SHA-256 file for --file (default: <file>.sha256)}
        {--source-version= : Version label to store (default: the "version" attribute of the text file root, if any)}
        {--inspect : Print the structure found in the files and write nothing}
        {--dry-run : Run every check and write nothing}';

    protected $description = 'Import the Tanzil Quran text and metadata (verified, verbatim, one transaction)';

    public function handle(QuranImporter $importer, QuranXmlParser $parser): int
    {
        $file = $this->resolve((string) $this->option('file'));
        $metaFile = $this->resolve((string) $this->option('meta'));

        try {
            if ($this->option('inspect')) {
                return $this->inspect($importer, $parser, $file, $metaFile);
            }

            $textChecksum = $importer->verifiedChecksum($file, $this->option('checksum') ? $this->resolve((string) $this->option('checksum')) : null);
            $metaChecksum = is_file($metaFile.'.sha256')
                ? $importer->verifiedChecksum($metaFile)
                : (is_file($metaFile) ? hash_file('sha256', $metaFile) : throw new RuntimeException("Metadata file not found: {$metaFile}"));

            $text = $parser->parseText($file);
            $meta = $parser->parseMetadata($metaFile);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $problems = $importer->problems($text, $meta);
        if ($problems !== []) {
            $this->error('Import refused, nothing written:');
            foreach (array_slice($problems, 0, 30) as $problem) {
                $this->line("  - {$problem}");
            }
            if (count($problems) > 30) {
                $this->line('  ... and '.(count($problems) - 30).' more.');
            }

            return self::FAILURE;
        }

        $version = $this->option('source-version') ?: ($text['root_attributes']['version'] ?? null);
        $ayatTotal = array_sum(array_map(fn (array $surah): int => count($surah['ayat']), $text['surahs']));
        $this->info('Checks passed: '.count($text['surahs'])." surahs, {$ayatTotal} ayat, every surah count matches the metadata.");
        $this->reportMetadata($meta);

        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing written.');

            return self::SUCCESS;
        }

        $written = $importer->write($text, $meta, $textChecksum, $metaChecksum, $version);
        $this->info("Imported {$written['surahs']} surahs and {$written['ayat']} ayat (source Tanzil Project, version ".($version ?? 'not given').", SHA-256 {$textChecksum}).");

        return self::SUCCESS;
    }

    private function inspect(QuranImporter $importer, QuranXmlParser $parser, string $file, string $metaFile): int
    {
        $this->info('INSPECT: nothing will be written.');
        $header = $parser->readHeaderComment($file);
        $this->line('Text file: '.$file);
        $this->line('  sha256 file: '.(is_file($file.'.sha256') ? 'present' : 'MISSING (create it before the real import)'));
        $this->line('  header comment: '.($header === null ? 'none found' : 'found ('.strlen($header).' bytes)'));

        $text = $parser->parseText($file);
        $ayatTotal = array_sum(array_map(fn (array $surah): int => count($surah['ayat']), $text['surahs']));
        $firstSurah = reset($text['surahs']) ?: ['attributes' => [], 'ayat' => []];
        $firstAyah = reset($firstSurah['ayat']) ?: ['attributes' => []];
        $this->line("  root element: <{$text['root']}> attributes: ".$this->describe($text['root_attributes']));
        $this->line('  first sura attributes: '.$this->describe($firstSurah['attributes']));
        $this->line('  first aya attributes (names only, text omitted): '.implode(', ', array_keys($firstAyah['attributes'])));
        $this->line('  counts: '.count($text['surahs'])." surahs, {$ayatTotal} ayat (expected {$importer->expectedSurahs()} and {$importer->expectedAyat()})");

        $bismillah = [];
        foreach ($text['surahs'] as $number => $surah) {
            foreach ($surah['ayat'] as $ayah => $row) {
                if ($row['bismillah'] !== null) {
                    $bismillah[] = "{$number}:{$ayah}";
                }
            }
        }
        $this->line('  bismillah: '.($bismillah === []
            ? 'no "bismillah" attribute anywhere; it is only present if it is inside an aya text (stored as is)'
            : 'carried in the "bismillah" attribute of '.count($bismillah).' ayat (first: '.implode(', ', array_slice($bismillah, 0, 5)).'); stored verbatim in quran_ayat.bismillah, the aya text is untouched'));

        $known = [QuranXmlParser::AYAH_INDEX_ATTRIBUTE, QuranXmlParser::AYAH_TEXT_ATTRIBUTE, QuranXmlParser::AYAH_BISMILLAH_ATTRIBUTE];
        $unknown = [];
        foreach ($text['surahs'] as $surah) {
            foreach ($surah['ayat'] as $row) {
                $unknown += array_fill_keys(array_diff(array_keys($row['attributes']), $known), true);
            }
        }
        $this->line('  aya attributes ignored by the importer: '.($unknown === [] ? 'none' : implode(', ', array_keys($unknown))));
        if ($text['duplicates'] !== []) {
            $this->warn('  duplicates: '.implode(', ', array_slice($text['duplicates'], 0, 10)));
        }

        $this->line('Metadata file: '.$metaFile);
        $meta = $parser->parseMetadata($metaFile);
        $firstMeta = reset($meta['surahs']) ?: ['attributes' => []];
        $this->line("  root element: <{$meta['root']}>, ".count($meta['surahs']).' sura entries');
        $this->line('  first sura attributes: '.$this->describe($firstMeta['attributes']));
        $this->reportMetadata($meta);

        $problems = $importer->problems($text, $meta);
        $this->line($problems === [] ? 'Consistency: OK, an import would pass its checks.' : 'Consistency: an import would be REFUSED:');
        foreach (array_slice($problems, 0, 30) as $problem) {
            $this->line("  - {$problem}");
        }

        return self::SUCCESS;
    }

    /** @param array<string, mixed> $meta */
    private function reportMetadata(array $meta): void
    {
        $this->line('  metadata fields present: '.($meta['fields_present'] === [] ? 'none' : implode(', ', $meta['fields_present'])));
        $this->line('  metadata fields MISSING (left empty): '.($meta['fields_missing'] === [] ? 'none' : implode(', ', $meta['fields_missing'])));
    }

    /** @param array<string, string> $attributes */
    private function describe(array $attributes): string
    {
        if ($attributes === []) {
            return '(none)';
        }

        return implode(', ', array_map(fn (string $name, string $value): string => $name.'="'.mb_strimwidth($value, 0, 40, '...').'"', array_keys($attributes), $attributes));
    }

    private function resolve(string $path): string
    {
        $absolute = preg_match('~^([A-Za-z]:[\\\\/]|/|\\\\)~', $path) === 1;

        return $absolute ? $path : base_path($path);
    }
}
