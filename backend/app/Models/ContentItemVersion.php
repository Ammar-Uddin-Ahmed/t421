<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Snapshot of a content item at one version: the public change log (F-066). */
class ContentItemVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['content_item_id', 'version', 'snapshot', 'change_note', 'created_by'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }
}
