<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A report that published religious content is wrong (F-066). Scholars accept or reject it. */
class ContentReport extends Model
{
    protected $fillable = ['content_item_id', 'version', 'reporter_id', 'category', 'note'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class, 'content_item_id');
    }
}
