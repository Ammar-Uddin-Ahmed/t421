<?php

namespace App\Services;

use RuntimeException;
use XMLReader;

/**
 * Reads the Tanzil XML formats. Nothing is trimmed, normalised or re-encoded: attribute values are returned
 * exactly as the XML parser decodes them.
 *
 * ASSUMED structure (confirm with `php artisan quran:import --inspect` on the first real files):
 *  - text file: a root element holding `sura` elements (attribute `index`), each holding `aya` elements
 *    (attributes `index`, `text`, optional `bismillah`, which appears on the first aya of some suras);
 *  - metadata file: `sura` elements (inside a `suras` element) with attributes such as `index`, `ayas`, `start`,
 *    `name`, `tname`, `ename`, `type`, `order`, `rukus`. Unknown attributes are ignored.
 */
class QuranXmlParser
{
    /** Table column => attribute in the metadata file's `sura` element. Adjust here if the real file differs. */
    public const SURAH_METADATA_MAP = [
        'name_ar' => 'name',
        'name_transliteration' => 'tname',
        'name_en' => 'ename',
        'revelation_type' => 'type',
        'revelation_order' => 'order',
        'rukus' => 'rukus',
    ];

    /** Integer columns of the map above. */
    public const INTEGER_FIELDS = ['revelation_order', 'rukus'];

    /** Attribute that carries the surah number in both files. */
    public const SURAH_INDEX_ATTRIBUTE = 'index';

    /** Attribute that carries the ayah number in the text file. */
    public const AYAH_INDEX_ATTRIBUTE = 'index';

    /** Attribute that carries the ayah text. */
    public const AYAH_TEXT_ATTRIBUTE = 'text';

    /** Optional attribute on an aya that carries the bismillah. */
    public const AYAH_BISMILLAH_ATTRIBUTE = 'bismillah';

    /** Attribute in the metadata file with the surah's ayah count. */
    public const META_AYAH_COUNT_ATTRIBUTE = 'ayas';

    /**
     * @return array{
     *     root: string,
     *     root_attributes: array<string, string>,
     *     surahs: array<int, array{attributes: array<string, string>, ayat: array<int, array{text: string, bismillah: ?string, attributes: array<string, string>}>}>,
     *     duplicates: list<string>
     * }
     */
    public function parseText(string $path): array
    {
        $result = ['root' => '', 'root_attributes' => [], 'surahs' => [], 'duplicates' => []];
        $reader = $this->open($path);
        $currentSurah = null;

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }
            if ($result['root'] === '') {
                $result['root'] = $reader->name;
                $result['root_attributes'] = $this->attributes($reader);

                continue;
            }
            if ($reader->name === 'sura') {
                $attributes = $this->attributes($reader);
                $currentSurah = $this->intOrNull($attributes[self::SURAH_INDEX_ATTRIBUTE] ?? null);
                if ($currentSurah === null) {
                    throw new RuntimeException('A sura element has no usable "'.self::SURAH_INDEX_ATTRIBUTE.'" attribute.');
                }
                if (isset($result['surahs'][$currentSurah])) {
                    $result['duplicates'][] = "surah {$currentSurah}";
                }
                $result['surahs'][$currentSurah] = ['attributes' => $attributes, 'ayat' => []];
            } elseif ($reader->name === 'aya' && $currentSurah !== null) {
                $attributes = $this->attributes($reader);
                $ayah = $this->intOrNull($attributes[self::AYAH_INDEX_ATTRIBUTE] ?? null);
                if ($ayah === null || ! array_key_exists(self::AYAH_TEXT_ATTRIBUTE, $attributes)) {
                    throw new RuntimeException("An aya in surah {$currentSurah} has no usable index or text attribute.");
                }
                if (isset($result['surahs'][$currentSurah]['ayat'][$ayah])) {
                    $result['duplicates'][] = "{$currentSurah}:{$ayah}";
                }
                $result['surahs'][$currentSurah]['ayat'][$ayah] = [
                    'text' => $attributes[self::AYAH_TEXT_ATTRIBUTE],
                    'bismillah' => $attributes[self::AYAH_BISMILLAH_ATTRIBUTE] ?? null,
                    'attributes' => $attributes,
                ];
            }
        }
        $reader->close();

        if ($result['root'] === '') {
            throw new RuntimeException("{$path} contains no XML elements.");
        }

        return $result;
    }

    /**
     * @return array{
     *     root: string,
     *     surahs: array<int, array{attributes: array<string, string>, ayah_count: ?int, fields: array<string, string|int>}>,
     *     fields_present: list<string>,
     *     fields_missing: list<string>
     * }
     */
    public function parseMetadata(string $path): array
    {
        $result = ['root' => '', 'surahs' => [], 'fields_present' => [], 'fields_missing' => []];
        $reader = $this->open($path);

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }
            if ($result['root'] === '') {
                $result['root'] = $reader->name;
            }
            if ($reader->name !== 'sura') {
                continue;
            }
            $attributes = $this->attributes($reader);
            $index = $this->intOrNull($attributes[self::SURAH_INDEX_ATTRIBUTE] ?? null);
            if ($index === null) {
                throw new RuntimeException('A metadata sura element has no usable "'.self::SURAH_INDEX_ATTRIBUTE.'" attribute.');
            }
            $fields = [];
            foreach (self::SURAH_METADATA_MAP as $column => $attribute) {
                if (isset($attributes[$attribute]) && $attributes[$attribute] !== '') {
                    $fields[$column] = in_array($column, self::INTEGER_FIELDS, true) ? (int) $attributes[$attribute] : $attributes[$attribute];
                }
            }
            $result['surahs'][$index] = [
                'attributes' => $attributes,
                'ayah_count' => $this->intOrNull($attributes[self::META_AYAH_COUNT_ATTRIBUTE] ?? null),
                'fields' => $fields,
            ];
        }
        $reader->close();

        if ($result['root'] === '') {
            throw new RuntimeException("{$path} contains no XML elements.");
        }

        foreach (array_keys(self::SURAH_METADATA_MAP) as $column) {
            $present = false;
            foreach ($result['surahs'] as $surah) {
                if (array_key_exists($column, $surah['fields'])) {
                    $present = true;
                    break;
                }
            }
            $result[$present ? 'fields_present' : 'fields_missing'][] = $column;
        }

        return $result;
    }

    /** The first XML comment near the top of the file (the copyright header), exactly as written, or null. */
    public function readHeaderComment(string $path): ?string
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $head = (string) file_get_contents($path, false, null, 0, 32768);

        return preg_match('/<!--(.*?)-->/s', $head, $match) === 1 ? $match[1] : null;
    }

    private function open(string $path): XMLReader
    {
        if (! is_file($path)) {
            throw new RuntimeException("File not found: {$path}");
        }
        $reader = new XMLReader;
        if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException("Cannot open {$path} as XML.");
        }

        return $reader;
    }

    /** @return array<string, string> */
    private function attributes(XMLReader $reader): array
    {
        $attributes = [];
        if ($reader->hasAttributes && $reader->moveToFirstAttribute()) {
            do {
                $attributes[$reader->name] = $reader->value;
            } while ($reader->moveToNextAttribute());
            $reader->moveToElement();
        }

        return $attributes;
    }

    private function intOrNull(?string $value): ?int
    {
        return $value !== null && preg_match('/^\d+$/', $value) === 1 ? (int) $value : null;
    }
}
