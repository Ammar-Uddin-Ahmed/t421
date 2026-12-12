<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One uploaded hadith file (F-063, ground rule 3). App\Jobs\ImportHadith reads it and makes one draft item per hadith
 * from a licensed, board-approved collection; scholars still approve each item before it is published.
 */
class ContentImport extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    public const ORIGIN_FILE = 'file';

    public const ORIGIN_HADEETHENC = 'hadeethenc';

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
