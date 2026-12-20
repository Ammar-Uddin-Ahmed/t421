<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Models\AuditLog;
use App\Models\ContentSource;
use App\Models\QuranAyah;
use App\Models\QuranEdition;
use App\Models\User;
use App\Services\Tajweed\TajweedEngine;
use App\Support\Qaida;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Imports one Quran data file (owner decision 6): refused unless its content source is approved by board resolution
 * with the licence confirmed in writing, and the file's SHA-256 matches the checksum pinned on the source (the first
 * import pins it). Every row is checked against the imported Tanzil text before anything is written; then the edition
 * and its rows are written in one transaction, replacing an earlier import of the same edition.
 *
 * File format (JSON): {"edition": {"code", "name", "language"?, "riwaya"?, "script"?}, "rows": [...]}. A translation row may
 * carry the translator's footnotes ("footnotes"), which the [n] markers in its text refer to.
 */
class QuranDataImporter
{
    /** @var array<string, array<string, string>> per kind: field => rule (int | text | ?text | url | level | rule) */
    /** Private-disk folder for Qaida clips uploaded in the admin panel. */
    public const QAIDA_AUDIO_DIR = 'qaida-audio';

    private const FIELDS = [
        'translation' => ['surah' => 'int', 'ayah' => 'int', 'text' => 'text', 'footnotes' => '?text'],
        'tafsir' => ['surah' => 'int', 'ayah_from' => 'int', 'ayah_to' => 'int', 'level' => 'level', 'text' => 'text'],
        'word_by_word' => ['surah' => 'int', 'ayah' => 'int', 'position' => 'int', 'text_ar' => 'text', 'meaning' => 'text', 'transliteration' => '?text', 'root' => '?text', 'lemma' => '?text', 'grammar' => '?text'],
        'recitation_audio' => ['surah' => 'int', 'ayah' => 'int', 'url' => 'url', 'duration_ms' => '?int', 'checksum' => '?text'],
        'mushaf_layout' => ['page' => 'int', 'surah' => 'int', 'ayah_from' => 'int', 'ayah_to' => 'int'],
        'tajweed_annotation' => ['surah' => 'int', 'ayah' => 'int', 'start' => 'int', 'length' => 'int', 'rule' => 'rule'],
        'riwaya_text' => ['surah' => 'int', 'ayah' => 'int', 'text' => 'text'],
        'qaida_audio' => ['item_key' => 'text', 'url' => 'audio', 'duration_ms' => '?int', 'checksum' => '?text'],
    ];

    /**
     * @return array{edition: QuranEdition, rows: int, checksum: string}
     *
     * @throws QuranImportRefused
     */
    /**
     * Recitation from a link pattern (admin panel, no server command): one file per ayah of the imported Tanzil text,
     * with {surah} and {ayah} replaced by three-digit numbers (001001). Written to a private file, then imported with
     * every usual check. The pattern must be https.
     *
     * @return array{edition: QuranEdition, rows: int, checksum: string}
     *
     * @throws QuranImportRefused
     */
    public function importRecitationPattern(ContentSource $source, string $code, string $name, string $pattern, ?User $actor = null, bool $dryRun = false): array
    {
        if (! str_starts_with($pattern, 'https://') || ! str_contains($pattern, '{surah}') || ! str_contains($pattern, '{ayah}')) {
            throw new QuranImportRefused(['The link pattern must start with https:// and contain {surah} and {ayah}.']);
        }
        $rows = QuranAyah::query()->orderBy('surah')->orderBy('ayah')->get(['surah', 'ayah'])
            ->map(fn (QuranAyah $a): array => ['surah' => $a->surah, 'ayah' => $a->ayah, 'url' => str_replace(['{surah}', '{ayah}'], [sprintf('%03d', $a->surah), sprintf('%03d', $a->ayah)], $pattern)])
            ->all();
        if ($rows === []) {
            throw new QuranImportRefused(['Import the Quran text first (quran:import).']);
        }
        $path = storage_path('app/private/quran-imports/recitation-'.$source->id.'-'.now()->format('YmdHis').'.json');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode(['edition' => ['code' => $code, 'name' => $name], 'rows' => $rows], JSON_UNESCAPED_SLASHES));

        return $this->import(QuranDataKind::Recitation, $source, $path, $actor, $dryRun);
    }

    /**
     * Qaida audio uploaded in the admin panel: each file is named after its Qaida item key ("letters.02.mp3", as in
     * php artisan qaida:audio-list). Every check runs first (names, then the usual import checks as a dry run); only
     * then are the clips moved to the private disk and imported. Nothing is kept when a check fails.
     *
     * @param  array<string, string>  $uploads  stored temporary path (local disk) => original file name
     * @return array{edition: QuranEdition, rows: int, checksum: string}
     *
     * @throws QuranImportRefused
     */
    public function importQaidaUploads(ContentSource $source, string $code, string $name, array $uploads, ?User $actor = null, bool $dryRun = false): array
    {
        $disk = Storage::disk('local');
        $keys = array_flip(Qaida::itemKeys());
        $problems = [];
        $rows = [];
        $moves = [];
        if (! preg_match('/^[a-z0-9][a-z0-9._-]{1,59}$/', $code)) {
            $problems[] = 'The edition code must be 2-60 lower-case letters, digits, dots, dashes or underscores.';
        }
        foreach ($uploads as $tmp => $original) {
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $key = strtolower(pathinfo($original, PATHINFO_FILENAME));
            if (! isset($keys[$key])) {
                $problems[] = "{$original}: not a Qaida item name (php artisan qaida:audio-list gives the names, for example letters.02.mp3).";

                continue;
            }
            if (! in_array($ext, ['mp3', 'm4a', 'wav', 'ogg', 'webm'], true)) {
                $problems[] = "{$original}: use mp3, m4a, wav, ogg or webm.";

                continue;
            }
            if (isset($rows[$key])) {
                $problems[] = "{$original}: {$key} was uploaded twice.";

                continue;
            }
            $target = self::QAIDA_AUDIO_DIR."/{$code}/{$key}.{$ext}";
            $moves[$tmp] = $target;
            $rows[$key] = ['item_key' => $key, 'url' => "local:{$target}", 'checksum' => hash_file('sha256', $disk->path($tmp))];
        }
        if ($uploads === []) {
            $problems[] = 'Upload at least one clip.';
        }
        if ($problems !== []) {
            $this->discard(array_keys($uploads));
            throw new QuranImportRefused($problems);
        }

        // Ordered as the Qaida is, so the same set of clips always gives the same manifest and checksum.
        uksort($rows, fn (string $a, string $b): int => $keys[$a] <=> $keys[$b]);
        $path = storage_path('app/private/quran-imports/qaida-audio-'.$source->id.'-'.now()->format('YmdHis').'.json');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode(['edition' => ['code' => $code, 'name' => $name], 'rows' => array_values($rows)], JSON_UNESCAPED_SLASHES));

        try {
            $checked = $this->import(QuranDataKind::QaidaAudio, $source, $path, $actor, true);
        } catch (QuranImportRefused $refused) {
            $this->discard(array_keys($uploads));
            throw $refused;
        }
        if ($dryRun) {
            $this->discard(array_keys($uploads));

            return $checked;
        }

        $disk->deleteDirectory(self::QAIDA_AUDIO_DIR."/{$code}");
        foreach ($moves as $tmp => $target) {
            $disk->move($tmp, $target);
        }

        return $this->import(QuranDataKind::QaidaAudio, $source, $path, $actor);
    }

    /** @param  list<string>  $paths */
    private function discard(array $paths): void
    {
        Storage::disk('local')->delete($paths);
    }

    public function import(QuranDataKind $kind, ContentSource $source, string $path, ?User $actor = null, bool $dryRun = false): array
    {
        if (! $kind->isImportable()) {
            throw new QuranImportRefused(["{$kind->value} is not imported from a file."]);
        }
        if ($source->kind !== $kind->value) {
            throw new QuranImportRefused(["Source #{$source->id} is registered as \"{$source->kind}\", not \"{$kind->value}\"."]);
        }
        if (! $source->isUsable()) {
            throw new QuranImportRefused(["Source #{$source->id} is not usable: it needs approval by a board resolution and a licence confirmed in writing."]);
        }
        if (! is_file($path)) {
            throw new QuranImportRefused(["File not found: {$path}"]);
        }

        $checksum = hash_file('sha256', $path);
        if ($source->checksum !== null && ! hash_equals($source->checksum, $checksum)) {
            throw new QuranImportRefused(["The file's SHA-256 ({$checksum}) does not match the checksum approved for this source ({$source->checksum})."]);
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || ! is_array($data['edition'] ?? null) || ! is_array($data['rows'] ?? null)) {
            throw new QuranImportRefused(['The file must be JSON with an "edition" object and a "rows" list.']);
        }

        [$edition, $rows, $problems] = $this->check($kind, $source, $data['edition'], $data['rows']);
        if ($problems !== []) {
            throw new QuranImportRefused($problems);
        }
        if ($dryRun) {
            return ['edition' => new QuranEdition, 'rows' => count($rows), 'checksum' => $checksum];
        }

        $model = DB::transaction(function () use ($kind, $source, $edition, $rows, $checksum, $actor): QuranEdition {
            $model = QuranEdition::query()->where('code', $edition['code'])->first() ?? (new QuranEdition)->forceFill(['code' => $edition['code']]);
            $model->forceFill([
                'content_source_id' => $source->id,
                'kind' => $kind,
                'name' => $edition['name'],
                'language' => $edition['language'],
                'riwaya' => $edition['riwaya'],
                'script' => $edition['script'],
                'file_checksum' => $checksum,
                'row_count' => count($rows),
                'imported_by' => $actor?->id,
                'imported_at' => now(),
            ])->save();

            DB::table($kind->table())->where('quran_edition_id', $model->id)->delete();
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table($kind->table())->insert(array_map(fn (array $row): array => ['quran_edition_id' => $model->id, ...$row], $chunk));
            }

            if ($source->checksum === null) {
                $source->forceFill(['checksum' => $checksum])->save();
            }
            AuditLog::record($actor, 'quran_data.imported', $model, ['kind' => $kind->value, 'source' => $source->id, 'rows' => count($rows), 'checksum' => $checksum]);

            return $model;
        });

        return ['edition' => $model, 'rows' => count($rows), 'checksum' => $checksum];
    }

    /**
     * @param  array<string, mixed>  $edition
     * @param  list<mixed>  $rows
     * @return array{0: array{code: string, name: string, language: ?string, riwaya: ?string, script: ?string}, 1: list<array<string, mixed>>, 2: list<string>}
     */
    private function check(QuranDataKind $kind, ContentSource $source, array $edition, array $rows): array
    {
        $problems = [];
        $code = (string) ($edition['code'] ?? '');
        if (! preg_match('/^[a-z0-9][a-z0-9._-]{1,59}$/', $code)) {
            $problems[] = 'edition.code must be 2-60 lower-case letters, digits, dots, dashes or underscores.';
        }
        if (blank($edition['name'] ?? null)) {
            $problems[] = 'edition.name is required.';
        }
        $existing = $code !== '' ? QuranEdition::query()->where('code', $code)->first() : null;
        if ($existing && ($existing->content_source_id !== $source->id || $existing->kind !== $kind)) {
            $problems[] = "Edition code \"{$code}\" already belongs to another source or kind.";
        }
        if ($kind === QuranDataKind::RiwayaText && blank($edition['riwaya'] ?? null)) {
            $problems[] = 'A riwaya text needs edition.riwaya (for example "warsh").';
        }
        if ($rows === []) {
            $problems[] = 'The file has no rows.';
        }

        // Qaida audio is matched to Qaida items, not to the Quran text, so it needs no Tanzil import.
        $qaida = $kind === QuranDataKind::QaidaAudio;
        $qaidaKeys = $qaida ? array_flip(Qaida::itemKeys()) : [];
        $counts = $qaida ? [0 => 0] : DB::table('quran_surahs')->pluck('ayah_count', 'surah')->map(fn ($n): int => (int) $n)->all();
        if ($counts === []) {
            $problems[] = 'Import the Tanzil Quran text first (php artisan quran:import): rows are checked against it.';
        }

        $clean = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            $where = 'Row '.($i + 1);
            if (! is_array($row)) {
                $problems[] = "{$where}: not an object.";

                continue;
            }
            [$values, $rowProblems] = $this->fields($kind, $row);
            foreach ($rowProblems as $p) {
                $problems[] = "{$where}: {$p}";
            }
            if ($rowProblems !== [] || $counts === []) {
                continue;
            }
            $refProblems = $qaida
                ? (isset($qaidaKeys[$values['item_key']]) ? [] : ["item_key \"{$values['item_key']}\" is not a Qaida item (php artisan qaida:audio-list shows them)."])
                : $this->referenceProblems($kind, $values, $counts);
            foreach ($refProblems as $p) {
                $problems[] = "{$where}: {$p}";
            }
            $key = match ($kind) {
                QuranDataKind::QaidaAudio => $values['item_key'],
                QuranDataKind::WordByWord => "{$values['surah']}:{$values['ayah']}:{$values['position']}",
                QuranDataKind::Tafsir, QuranDataKind::MushafLayout, QuranDataKind::TajweedAnnotation => null,
                default => "{$values['surah']}:{$values['ayah']}",
            };
            if ($key !== null && isset($seen[$key])) {
                $problems[] = "{$where}: {$key} appears twice.";
            }
            $seen[$key ?? $i] = true;
            $clean[] = $values;
            if (count($problems) > 200) {
                break;
            }
        }

        return [[
            'code' => $code,
            'name' => trim((string) ($edition['name'] ?? '')),
            'language' => filled($edition['language'] ?? null) ? substr((string) $edition['language'], 0, 10) : null,
            'riwaya' => filled($edition['riwaya'] ?? null) ? substr((string) $edition['riwaya'], 0, 60) : null,
            'script' => filled($edition['script'] ?? null) ? substr((string) $edition['script'], 0, 60) : null,
        ], $clean, $problems];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function fields(QuranDataKind $kind, array $row): array
    {
        $values = [];
        $problems = [];
        foreach (self::FIELDS[$kind->value] as $field => $rule) {
            $optional = str_starts_with($rule, '?');
            $rule = ltrim($rule, '?');
            $value = $row[$field] ?? null;
            if ($value === null || $value === '') {
                if (! $optional) {
                    $problems[] = "{$field} is required.";
                }
                $values[$field] = null;

                continue;
            }
            $ok = match ($rule) {
                'int' => is_int($value) && $value >= ($field === 'start' ? 0 : 1),
                'text' => is_string($value) && trim($value) !== '',
                'url' => is_string($value) && str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL) !== false,
                // Qaida audio: an https link, or a clip uploaded in the admin panel (private disk, "local:<path>").
                'audio' => is_string($value) && ((str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL) !== false)
                    || preg_match('#^local:'.preg_quote(self::QAIDA_AUDIO_DIR, '#').'/[a-z0-9._-]+/[a-z_]+\.\d{2}\.(mp3|m4a|wav|ogg|webm)$#', $value) === 1),
                'level' => in_array($value, ['short', 'detailed'], true),
                'rule' => in_array($value, TajweedEngine::RULES, true),
            };
            if (! $ok) {
                $problems[] = "{$field} is not valid.";
            }
            $values[$field] = is_string($value) ? trim($value) : $value;
        }

        return [$values, $problems];
    }

    /**
     * @param  array<string, mixed>  $v
     * @param  array<int, int>  $counts
     * @return list<string>
     */
    private function referenceProblems(QuranDataKind $kind, array $v, array $counts): array
    {
        $surah = $v['surah'];
        if (! isset($counts[$surah])) {
            return ["surah {$surah} does not exist."];
        }
        $max = $counts[$surah];
        $problems = [];
        foreach (['ayah', 'ayah_from', 'ayah_to'] as $field) {
            if (isset($v[$field]) && $v[$field] > $max) {
                $problems[] = "{$surah}:{$v[$field]} does not exist.";
            }
        }
        if (isset($v['ayah_from'], $v['ayah_to']) && $v['ayah_to'] < $v['ayah_from']) {
            $problems[] = 'ayah_to is before ayah_from.';
        }
        if ($kind === QuranDataKind::MushafLayout && $v['page'] > (int) config('quran_study.mushaf_pages')) {
            $problems[] = 'page is out of range.';
        }
        if ($kind === QuranDataKind::TajweedAnnotation) {
            $text = DB::table('quran_ayat')->where('surah', $surah)->where('ayah', $v['ayah'])->value('text');
            if ($text === null || mb_strlen((string) $text) < $v['start'] + $v['length']) {
                $problems[] = 'the mark falls outside the Tanzil text of the ayah.';
            }
        }

        return $problems;
    }
}
