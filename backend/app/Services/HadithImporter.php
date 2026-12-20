<?php

namespace App\Services;

use App\Enums\ContentArea;
use App\Jobs\ImportHadith;
use App\Models\ContentImport;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Bulk hadith import (F-063, ground rule 3). An admin uploads a CSV or JSON file of hadith from one collection that the
 * board approved and whose licence is confirmed in writing. A queued job makes one draft item per hadith, with its
 * reference, grade and grading authority, and (by default) sends it to the scholars' review queue. The text is copied
 * exactly as it is in the file: nothing here, and no AI, writes or changes hadith text. A hadith already imported from the
 * same collection (same reference) is skipped, so a file can be uploaded again after fixing its bad rows.
 */
class HadithImporter
{
    public const MAX_ROWS = 5000;

    /** Columns a file may have. reference, grade, grading_authority and text_ar or text_en are required. */
    public const COLUMNS = ['reference', 'title_en', 'title_ar', 'text_ar', 'text_en', 'text_ur', 'grade', 'grading_authority'];

    private const LIMITS = ['reference' => 200, 'title_en' => 200, 'title_ar' => 200, 'grade' => 255, 'grading_authority' => 500, 'text_ar' => 20000, 'text_en' => 20000, 'text_ur' => 20000];

    private const DISK = 'local';

    /**
     * Where imported hadith can be filed. They stay hadith (text, grade and references from the source); the area decides
     * where they appear (the Duas section, Seerah, Character, Beliefs) and which scholars review them. Fiqh and worship are
     * left out: they need each school's position approved by a scholar of that school.
     */
    public const AREAS = [ContentArea::Hadith, ContentArea::DuaAdhkar, ContentArea::Seerah, ContentArea::Akhlaq, ContentArea::Aqidah];

    /** Most hadith one HadeethEnc fetch may bring in (each needs three API calls, all within one queued job). */
    public const MAX_FETCH = 200;

    public function __construct(private ContentReviewService $reviews, private HadeethEncClient $hadeethEnc) {}

    /** @return array<int, string> hadith collections that can be imported from now, id => name */
    public function sourceOptions(): array
    {
        return ContentSource::query()->where('kind', 'hadith_collection')->orderBy('name')->get()
            ->filter(fn (ContentSource $source): bool => $source->isUsable())
            ->mapWithKeys(fn (ContentSource $source): array => [$source->id => $source->name])
            ->all();
    }

    /** Record the upload and queue the import. $path is the file's path on the private disk. */
    public function start(User $admin, int $sourceId, string $path, string $fileName, ?string $app, bool $submitForReview, ContentArea|string $area = ContentArea::Hadith): ContentImport
    {
        $area = $this->area($area);
        $errors = array_filter([
            'area' => $area !== null ? null : __('content_imports.errors.area'),
            'admin' => $admin->isAdmin() ? null : __('content_imports.errors.admin'),
            'content_source_id' => array_key_exists($sourceId, $this->sourceOptions()) ? null : __('content_imports.errors.source'),
            'app' => in_array($app, [null, 'quran', 'pro'], true) ? null : __('ai_drafts.errors.app'),
            'file' => Storage::disk(self::DISK)->exists($path) ? null : __('content_imports.errors.file'),
        ]);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $import = ContentImport::query()->create([
            'content_source_id' => $sourceId,
            'uploaded_by' => $admin->id,
            'app' => $app,
            'file_name' => mb_substr($fileName, 0, 255),
            'file_path' => $path,
            'options' => ['area' => $area?->value],
            'submit_for_review' => $submitForReview,
        ]);
        ImportHadith::dispatch($import);

        return $import->refresh();
    }

    /**
     * Queue a fetch of up to $limit hadith in one HadeethEnc category. $sourceId is the content source the board approved
     * for HadeethEnc, so its terms and attribution are on record.
     */
    public function startFetch(User $admin, int $sourceId, int $categoryId, int $limit, ?string $app, bool $submitForReview, ContentArea|string $area = ContentArea::Hadith): ContentImport
    {
        $area = $this->area($area);
        $errors = array_filter([
            'area' => $area !== null ? null : __('content_imports.errors.area'),
            'admin' => $admin->isAdmin() ? null : __('content_imports.errors.admin'),
            'content_source_id' => array_key_exists($sourceId, $this->sourceOptions()) ? null : __('content_imports.errors.source'),
            'limit' => $limit >= 1 && $limit <= self::MAX_FETCH ? null : __('content_imports.errors.limit', ['max' => self::MAX_FETCH]),
            'app' => in_array($app, [null, 'quran', 'pro'], true) ? null : __('ai_drafts.errors.app'),
        ]);
        if ($errors === []) {
            try {
                $category = $this->hadeethEnc->categories()[$categoryId] ?? null;
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['category_id' => __('content_imports.errors.hadeethenc_unavailable')]);
            }
            if ($category === null) {
                $errors['category_id'] = __('content_imports.errors.category');
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $import = ContentImport::query()->create([
            'content_source_id' => $sourceId,
            'uploaded_by' => $admin->id,
            'origin' => ContentImport::ORIGIN_HADEETHENC,
            'options' => ['category_id' => $categoryId, 'limit' => $limit, 'area' => $area?->value],
            'app' => $app,
            'file_name' => mb_substr('HadeethEnc: '.$category, 0, 255),
            'submit_for_review' => $submitForReview,
        ]);
        ImportHadith::dispatch($import);

        return $import->refresh();
    }

    /** Read the file and make the items (run by ImportHadith). Does nothing unless the import is still queued. */
    public function run(ContentImport $import): void
    {
        if ($import->status !== ContentImport::STATUS_QUEUED) {
            return;
        }
        $source = $import->source;
        $area = $this->area((string) ($import->options['area'] ?? ContentArea::Hadith->value)) ?? ContentArea::Hadith;
        $admin = $import->uploader;
        if ($source === null || ! $source->isUsable() || $source->kind !== 'hadith_collection') {
            $this->fail($import, 'source_unusable');

            return;
        }
        if ($admin === null || ! $admin->isAdmin()) {
            $this->fail($import, 'uploader_missing');

            return;
        }

        $rowErrors = [];
        try {
            $rows = $import->origin === ContentImport::ORIGIN_HADEETHENC
                ? $this->fetch($import, $rowErrors)
                : $this->read((string) $import->file_path);
        } catch (RuntimeException $e) {
            $this->fail($import, $e->getMessage());

            return;
        }

        $seen = ContentItem::query()->where('content_source_id', $source->id)->whereNotNull('source_locator')
            ->pluck('source_locator')->mapWithKeys(fn (string $locator): array => [$this->key($locator) => true])->all();
        $created = $skipped = 0;
        $fetchErrors = count($rowErrors);

        foreach ($rows as $index => $row) {
            $line = $index + 2; // the first line of a file is the header, and people count from 1
            $code = $this->problem($row);
            if ($code === null && isset($seen[$this->key($row['reference'])])) {
                $skipped++;

                continue;
            }
            if ($code !== null) {
                $rowErrors[] = ['row' => $line, 'reference' => mb_substr((string) ($row['reference'] ?? ''), 0, 60), 'code' => $code];

                continue;
            }

            try {
                DB::transaction(function () use ($row, $source, $import, $admin, $area): void {
                    $item = $this->reviews->create([
                        'area' => $area,
                        'app' => $import->app,
                        'title_en' => $row['title_en'] !== '' ? $row['title_en'] : mb_substr("{$source->name} {$row['reference']}", 0, 200),
                        'title_ar' => $row['title_ar'] !== '' ? $row['title_ar'] : null,
                        'body' => [
                            ...array_filter(['ar' => $row['text_ar'], 'en' => $row['text_en'], 'ur' => $row['text_ur']], fn (string $text): bool => $text !== ''),
                            ...($row['extra'] ?? []),
                        ],
                        'content_source_id' => $source->id,
                        'source_locator' => $row['reference'],
                        'hadith_grade' => $row['grade'],
                        'grading_authority' => $row['grading_authority'],
                    ], $admin);
                    $item->forceFill(['content_import_id' => $import->id])->save();
                    if ($import->submit_for_review) {
                        $this->reviews->submit($item, $admin);
                    }
                });
                $created++;
                $seen[$this->key($row['reference'])] = true;
            } catch (ValidationException $e) {
                $rowErrors[] = ['row' => $line, 'reference' => mb_substr($row['reference'], 0, 60), 'code' => 'rejected', 'message' => mb_substr((string) collect($e->errors())->flatten()->first(), 0, 200)];
            }
        }

        $this->deleteFile($import);
        $import->forceFill([
            'status' => ContentImport::STATUS_DONE,
            'total_rows' => count($rows) + $fetchErrors,
            'created_count' => $created,
            'skipped_count' => $skipped,
            'failed_count' => count($rowErrors),
            'row_errors' => array_slice($rowErrors, 0, 200),
            'file_path' => null,
        ])->save();
    }

    public function fail(ContentImport $import, string $error): void
    {
        if ($import->status !== ContentImport::STATUS_QUEUED) {
            return;
        }
        $this->deleteFile($import);
        $import->forceFill(['status' => ContentImport::STATUS_FAILED, 'error' => mb_substr($error, 0, 300), 'file_path' => null])->save();
    }

    /**
     * HadeethEnc hadith as import rows. The texts, grade and attribution are HadeethEnc's, unchanged; their explanation,
     * lessons and detailed references go in the item's body so the content page and the AI tutor can use them.
     *
     * @param  list<array{row: int, reference: string, code: string}>  $rowErrors  hadith that could not be fetched
     * @return list<array<string, mixed>>
     */
    private function fetch(ContentImport $import, array &$rowErrors): array
    {
        $options = (array) $import->options;
        $ids = $this->hadeethEnc->hadithIds((int) ($options['category_id'] ?? 0), min(self::MAX_FETCH, (int) ($options['limit'] ?? 0)));
        if ($ids === []) {
            throw new RuntimeException('no_rows');
        }

        $rows = [];
        foreach ($ids as $index => $id) {
            try {
                $records = $this->hadeethEnc->hadith($id);
            } catch (RuntimeException) {
                $rowErrors[] = ['row' => $index + 1, 'reference' => "HadeethEnc {$id}", 'code' => 'unavailable'];

                continue;
            }
            $ar = $records['ar'];
            $en = $records['en'] ?? [];
            $text = fn (array $record, string $field): string => trim(str_replace(["\r\n", "\r"], "\n", (string) ($record[$field] ?? '')));
            $perLanguage = fn (string $field): array => array_filter(collect($records)->map(fn (array $record): string => $text($record, $field))->all(), fn (string $value): bool => $value !== '');
            $hints = array_filter(collect($records)->map(fn (array $record): array => array_values(array_filter(array_map(fn ($hint): string => trim(str_replace(["\r\n", "\r"], "\n", (string) $hint)), (array) ($record['hints'] ?? [])))))->all());

            $rows[] = [
                'reference' => "HadeethEnc {$id}",
                'title_en' => $this->label($text($en, 'title')),
                'title_ar' => $this->label($text($ar, 'title')),
                'text_ar' => $text($ar, 'hadeeth'),
                'text_en' => $text($en, 'hadeeth'),
                'text_ur' => $text($records['ur'] ?? [], 'hadeeth'),
                'grade' => $text($en, 'grade') ?: $text($ar, 'grade'),
                'grading_authority' => implode(' · ', array_filter(['HadeethEnc.com', $text($en, 'attribution') ?: $text($ar, 'attribution')])),
                'extra' => array_filter([
                    'explanation' => $perLanguage('explanation'),
                    'hints' => $hints,
                    'reference_detail' => $text($ar, 'reference'),
                    'hadeethenc' => ['id' => $id, 'url' => "https://hadeethenc.com/en/browse/hadith/{$id}"],
                ]),
            ];
        }

        return $rows;
    }

    private function area(ContentArea|string $area): ?ContentArea
    {
        $area = $area instanceof ContentArea ? $area : ContentArea::tryFrom($area);

        return in_array($area, self::AREAS, true) ? $area : null;
    }

    /** Titles are labels; a very long one is shortened to fit, never the hadith text itself. */
    private function label(string $title): string
    {
        return mb_strlen($title) > 200 ? mb_substr($title, 0, 199).'…' : $title;
    }

    /**
     * @return list<array<string, string>> rows keyed by the known columns, every value a trimmed string
     *
     * @throws RuntimeException with a content_imports.errors key when the file cannot be used at all
     */
    private function read(string $path): array
    {
        if ($path === '' || ! Storage::disk(self::DISK)->exists($path)) {
            throw new RuntimeException('file_missing');
        }
        $contents = (string) Storage::disk(self::DISK)->get($path);
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        if (! mb_check_encoding($contents, 'UTF-8')) {
            throw new RuntimeException('not_utf8');
        }

        $rows = str_ends_with(strtolower($path), '.json') || str_starts_with(ltrim($contents), '[') ? $this->json($contents) : $this->csv($contents);
        if ($rows === []) {
            throw new RuntimeException('no_rows');
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new RuntimeException('too_many_rows');
        }
        if (! array_key_exists('reference', $rows[0])) {
            throw new RuntimeException('missing_columns');
        }

        return array_map(fn (array $row): array => collect(self::COLUMNS)->mapWithKeys(fn (string $column): array => [
            $column => trim(str_replace(["\r\n", "\r"], "\n", (string) ($row[$column] ?? ''))),
        ])->all(), $rows);
    }

    /** @return list<array<string, mixed>> */
    private function json(string $contents): array
    {
        $data = json_decode($contents, true);
        if (! is_array($data) || ! array_is_list($data)) {
            throw new RuntimeException('invalid_json');
        }

        return array_values(array_map(
            fn ($row): array => is_array($row) ? collect($row)->mapWithKeys(fn ($value, $key): array => [$this->column((string) $key) => is_scalar($value) ? (string) $value : ''])->all() : [],
            $data,
        ));
    }

    /** @return list<array<string, string>> */
    private function csv(string $contents): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $contents, 2) ?: [''];
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);
        $header = fgetcsv($handle, null, $delimiter, '"', '');
        if (! is_array($header) || $header === [null]) {
            fclose($handle);

            return [];
        }
        $header = array_map(fn ($name): string => $this->column((string) $name), $header);

        $rows = [];
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($cells === [null] || implode('', array_map('strval', $cells)) === '') {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice(array_map('strval', $cells), 0, count($header)), count($header), ''));
        }
        fclose($handle);

        return $rows;
    }

    /** "Grading Authority" and "grading-authority" both mean grading_authority. */
    private function column(string $name): string
    {
        return (string) preg_replace('/[\s\-]+/', '_', mb_strtolower(trim($name)));
    }

    /** @param  array<string, string>  $row */
    private function problem(array $row): ?string
    {
        return match (true) {
            $row['reference'] === '' => 'missing_reference',
            $row['text_ar'] === '' && $row['text_en'] === '' => 'missing_text',
            $row['grade'] === '' => 'missing_grade',
            $row['grading_authority'] === '' => 'missing_authority',
            collect(self::LIMITS)->contains(fn (int $max, string $column): bool => mb_strlen($row[$column]) > $max) => 'too_long',
            default => null,
        };
    }

    /** References compare without case or extra spaces: "Bukhari 1" and "bukhari  1" are the same hadith. */
    private function key(string $reference): string
    {
        return (string) preg_replace('/\s+/u', ' ', mb_strtolower(trim($reference)));
    }

    private function deleteFile(ContentImport $import): void
    {
        if (filled($import->file_path)) {
            Storage::disk(self::DISK)->delete((string) $import->file_path);
        }
    }
}
