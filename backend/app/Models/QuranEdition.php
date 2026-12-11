<?php

namespace App\Models;

use App\Enums\QuranDataKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One imported data file (a translation, tafsir, word-by-word set, recitation manifest, mushaf layout, tajweed annotation
 * or riwaya text). Written only by App\Services\QuranDataImporter; shown only while its source stays usable.
 */
class QuranEdition extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['kind' => QuranDataKind::class, 'imported_at' => 'datetime', 'row_count' => 'integer'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class, 'content_source_id');
    }

    /** Editions of this kind whose source is still approved by the board with a licence in writing. */
    public function scopeUsable(Builder $query, ?QuranDataKind $kind = null): Builder
    {
        return $query
            ->when($kind, fn (Builder $q) => $q->where('kind', $kind->value))
            ->whereHas('source', fn (Builder $q) => $q->where('status', 'approved')->whereNotNull('board_resolution_id')->whereNotNull('licence_confirmed_at'));
    }

    /** @return array{code: string, name: string, language: ?string, riwaya: ?string, script: ?string, source: array{name: string, author: ?string, attribution: string, licence: ?string, checksum: string}} */
    public function toPublicArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'language' => $this->language,
            'riwaya' => $this->riwaya,
            'script' => $this->script,
            'source' => [
                'name' => $this->source->name,
                'author' => $this->source->author,
                'attribution' => $this->source->attribution,
                'licence' => $this->source->licence_name,
                'checksum' => $this->file_checksum,
            ],
        ];
    }
}
