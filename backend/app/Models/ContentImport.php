<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One content import (F-063, ground rule 3, decision 6): a hadith file or a HadeethEnc fetch (App\Jobs\ImportHadith makes
 * one draft item per hadith, which scholars approve), or a whole Quran translation fetched from QuranEnc
 * (App\Jobs\ImportQuranTranslation, through the Quran data import and its checks).
 */
class ContentImport extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    public const ORIGIN_FILE = 'file';

    public const ORIGIN_HADEETHENC = 'hadeethenc';

    public const ORIGIN_QURANENC = 'quranenc';

    protected $fillable = ['content_source_id', 'uploaded_by', 'origin', 'options', 'app', 'file_name', 'file_path', 'submit_for_review'];

    protected function casts(): array
    {
        return ['submit_for_review' => 'boolean', 'row_errors' => 'array', 'options' => 'array'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class, 'content_source_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }
}
