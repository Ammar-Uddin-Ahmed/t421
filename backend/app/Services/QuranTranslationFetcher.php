<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Jobs\ImportQuranTranslation;
use App\Models\ContentImport;
use App\Models\ContentSource;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Quran translations from QuranEnc (owner decision 6). The admin picks a translation and the content source the board
 * approved for it (kind "translation", licence confirmed in writing). A queued job fetches all 114 surahs, writes them in
 * the Quran data file format, and imports that file with QuranDataImporter: every ayah is checked against the Tanzil
 * text, nothing is written if anything is wrong, and the first import pins the file's checksum on the source, so a later
 * QuranEnc version is refused until the board approves it as a new source. The text and footnotes are QuranEnc's,
 * unchanged.
 */
class QuranTranslationFetcher
{
    private const DISK = 'local';

    public function __construct(private QuranEncClient $quranEnc, private QuranDataImporter $importer) {}

    /** @return array<int, string> translation sources that can be imported into now, id => name */
    public function sourceOptions(): array
    {
        return ContentSource::query()->where('kind', QuranDataKind::Translation->value)->orderBy('name')->get()
            ->filter(fn (ContentSource $source): bool => $source->isUsable())
            ->mapWithKeys(fn (ContentSource $source): array => [$source->id => $source->name])
            ->all();
    }

    /** @return array<string, string> QuranEnc translation key => "language · title (version)", for the form */
    public function translationOptions(): array
    {
        return collect($this->quranEnc->translations())
            ->mapWithKeys(fn (array $t): array => [$t['key'] => strtoupper($t['language']).' · '.$t['title'].($t['version'] ? " (v{$t['version']})" : '')])
            ->all();
    }

    public function start(User $admin, int $sourceId, string $key): ContentImport
    {
        $errors = array_filter([
            'admin' => $admin->isAdmin() ? null : __('content_imports.errors.admin'),
            'content_source_id' => array_key_exists($sourceId, $this->sourceOptions()) ? null : __('content_imports.errors.translation_source'),
        ]);
        if ($errors === []) {
            try {
                $translation = $this->quranEnc->translations()[$key] ?? null;
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['key' => __('content_imports.errors.quranenc_unavailable')]);
            }
            if ($translation === null) {
                $errors['key'] = __('content_imports.errors.translation');
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $import = ContentImport::query()->create([
            'content_source_id' => $sourceId,
            'uploaded_by' => $admin->id,
            'origin' => ContentImport::ORIGIN_QURANENC,
            'options' => ['key' => $key, 'title' => $translation['title'], 'language' => $translation['language'], 'version' => $translation['version']],
            'file_name' => mb_substr('QuranEnc: '.$translation['title'].($translation['version'] ? " v{$translation['version']}" : ''), 0, 255),
            'submit_for_review' => false,
        ]);
        ImportQuranTranslation::dispatch($import);

        return $import->refresh();
    }

    /** Fetch and import (run by ImportQuranTranslation). Does nothing unless the import is still queued. */
    public function run(ContentImport $import): void
    {
        if ($import->status !== ContentImport::STATUS_QUEUED) {
            return;
        }
        $options = (array) $import->options;
        $source = $import->source;
        if ($source === null || ! $source->isUsable() || $source->kind !== QuranDataKind::Translation->value) {
            $this->fail($import, 'source_unusable');

            return;
        }

        try {
            $rows = $this->quranEnc->translation((string) $options['key']);
        } catch (RuntimeException) {
            $this->fail($import, 'quranenc_unavailable');

            return;
        }

        $path = 'quran-imports/quranenc-'.$import->id.'.json';
        Storage::disk(self::DISK)->put($path, (string) json_encode([
            'edition' => [
                'code' => 'quranenc-'.strtolower((string) $options['key']),
                'name' => (string) $options['title'],
                'language' => (string) ($options['language'] ?? '') ?: null,
            ],
            'rows' => $rows,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $result = $this->importer->import(QuranDataKind::Translation, $source, Storage::disk(self::DISK)->path($path), $import->uploader);
            $import->forceFill([
                'status' => ContentImport::STATUS_DONE,
                'total_rows' => count($rows),
                'created_count' => $result['rows'],
                'options' => [...$options, 'edition' => $result['edition']->code, 'checksum' => $result['checksum']],
            ])->save();
        } catch (QuranImportRefused $e) {
            $problems = array_values(array_slice($e->problems, 0, 200));
            $import->forceFill([
                'status' => ContentImport::STATUS_FAILED,
                'error' => 'quran_refused',
                'total_rows' => count($rows),
                'failed_count' => count($e->problems),
                'row_errors' => array_map(fn (string $problem, int $i): array => ['row' => $i + 1, 'reference' => '', 'code' => 'rejected', 'message' => mb_substr($problem, 0, 200)], $problems, array_keys($problems)),
            ])->save();
        } finally {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function fail(ContentImport $import, string $error): void
    {
        if ($import->status === ContentImport::STATUS_QUEUED) {
            $import->forceFill(['status' => ContentImport::STATUS_FAILED, 'error' => mb_substr($error, 0, 300)])->save();
        }
    }
}
