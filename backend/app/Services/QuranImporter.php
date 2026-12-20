<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Imports the Tanzil Quran text and metadata. Verifies the SHA-256 of the data file, parses both files, checks
 * the totals and per-surah counts, then upserts in ONE transaction. Text is stored byte-for-byte as parsed.
 *
 * The expected totals default to the real Quran (114 surahs, 6,236 ayat) from config/quran.php; tests may pass
 * smaller numbers to the constructor. The command always uses the defaults.
 */
class QuranImporter
{
    public const SOURCE_NAME = 'Tanzil Project';

    public function __construct(
        private readonly QuranXmlParser $parser,
        private readonly ?int $expectedSurahs = null,
        private readonly ?int $expectedAyat = null,
    ) {}

    public function expectedSurahs(): int
    {
        return $this->expectedSurahs ?? (int) config('quran.expected_surahs');
    }

    public function expectedAyat(): int
    {
        return $this->expectedAyat ?? (int) config('quran.expected_ayat');
    }

    /**
     * Returns the SHA-256 of the file after checking it against the sidecar file (default `<file>.sha256`).
     * Throws when the checksum file is missing, unreadable, malformed or different.
     */
    public function verifiedChecksum(string $file, ?string $checksumFile = null): string
    {
        if (! is_file($file)) {
            throw new RuntimeException("Data file not found: {$file}");
        }
        $checksumFile ??= $file.'.sha256';
        if (! is_file($checksumFile)) {
            throw new RuntimeException("Checksum file not found: {$checksumFile}. Refusing to import an unverified file.");
        }
        $expected = $this->readChecksumFile($checksumFile);
        $actual = hash_file('sha256', $file);
        if (! hash_equals($expected, $actual)) {
            throw new RuntimeException("SHA-256 mismatch for {$file}: file is {$actual}, {$checksumFile} says {$expected}.");
        }

        return $actual;
    }

    /**
     * Problems that must stop the import (empty list means the pair is consistent).
     *
     * @param  array<string, mixed>  $text  result of QuranXmlParser::parseText()
     * @param  array<string, mixed>  $meta  result of QuranXmlParser::parseMetadata()
     * @return list<string>
     */
    public function problems(array $text, array $meta): array
    {
        $problems = [];
        $surahs = $text['surahs'];
        $total = array_sum(array_map(fn (array $surah): int => count($surah['ayat']), $surahs));

        foreach ($text['duplicates'] as $duplicate) {
            $problems[] = "Duplicate entry in the text file: {$duplicate}.";
        }
        if (count($surahs) !== $this->expectedSurahs()) {
            $problems[] = 'Found '.count($surahs)." surahs, expected {$this->expectedSurahs()}.";
        }
        if ($total !== $this->expectedAyat()) {
            $problems[] = "Found {$total} ayat, expected {$this->expectedAyat()}.";
        }
        $expectedNumbers = range(1, max(1, $this->expectedSurahs()));
        if (array_diff($expectedNumbers, array_keys($surahs)) !== [] || array_diff(array_keys($surahs), $expectedNumbers) !== []) {
            $problems[] = 'Surah numbers are not 1 to '.$this->expectedSurahs().'.';
        }
        foreach ($surahs as $number => $surah) {
            $count = count($surah['ayat']);
            if ($count === 0 || array_keys($surah['ayat']) !== range(1, $count)) {
                $problems[] = "Surah {$number} ayah numbers are not a continuous 1 to n sequence.";
            }
            foreach ($surah['ayat'] as $ayah => $row) {
                if ($row['text'] === '') {
                    $problems[] = "Ayah {$number}:{$ayah} has empty text.";
                }
            }
            $metaCount = $meta['surahs'][$number]['ayah_count'] ?? null;
            if ($metaCount === null) {
                $problems[] = "Surah {$number} has no ayah count in the metadata file.";
            } elseif ($metaCount !== $count) {
                $problems[] = "Surah {$number}: text file has {$count} ayat, metadata says {$metaCount}.";
            }
        }
        foreach (array_diff(array_keys($meta['surahs']), array_keys($surahs)) as $extra) {
            $problems[] = "Metadata lists surah {$extra}, which is not in the text file.";
        }

        return $problems;
    }

    /**
     * Writes everything in one transaction. Call only after problems() is empty. Idempotent (upsert).
     *
     * @param  array<string, mixed>  $text
     * @param  array<string, mixed>  $meta
     * @return array{surahs: int, ayat: int}
     */
    public function write(array $text, array $meta, string $textChecksum, string $metaChecksum, ?string $version): array
    {
        $now = now()->toDateTimeString();
        $ayatCount = 0;

        DB::transaction(function () use ($text, $meta, $textChecksum, $metaChecksum, $version, $now, &$ayatCount): void {
            $ayatRows = [];
            foreach ($text['surahs'] as $number => $surah) {
                foreach ($surah['ayat'] as $ayah => $row) {
                    $ayatRows[] = [
                        'surah' => $number,
                        'ayah' => $ayah,
                        'text' => $row['text'],
                        'bismillah' => $row['bismillah'],
                        'source' => self::SOURCE_NAME,
                        'source_version' => $version,
                        'file_checksum' => $textChecksum,
                        'imported_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($ayatRows, 500) as $chunk) {
                DB::table('quran_ayat')->upsert($chunk, ['surah', 'ayah'], ['text', 'bismillah', 'source', 'source_version', 'file_checksum', 'imported_at']);
            }
            $ayatCount = count($ayatRows);

            $surahRows = [];
            foreach ($text['surahs'] as $number => $surah) {
                $surahRows[] = array_merge(
                    array_fill_keys(array_keys(QuranXmlParser::SURAH_METADATA_MAP), null),
                    $meta['surahs'][$number]['fields'] ?? [],
                    [
                        'surah' => $number,
                        'ayah_count' => count($surah['ayat']),
                        'source' => self::SOURCE_NAME,
                        'source_version' => $version,
                        'file_checksum' => $metaChecksum,
                        'imported_at' => $now,
                    ],
                );
            }
            DB::table('quran_surahs')->upsert(
                $surahRows,
                ['surah'],
                array_merge(array_keys(QuranXmlParser::SURAH_METADATA_MAP), ['ayah_count', 'source', 'source_version', 'file_checksum', 'imported_at']),
            );
        });

        return ['surahs' => count($text['surahs']), 'ayat' => $ayatCount];
    }

    private function readChecksumFile(string $checksumFile): string
    {
        $contents = (string) file_get_contents($checksumFile);
        if (preg_match('/\b([a-fA-F0-9]{64})\b/', $contents, $match) !== 1) {
            throw new RuntimeException("{$checksumFile} does not contain a 64-character SHA-256.");
        }

        return strtolower($match[1]);
    }
}
