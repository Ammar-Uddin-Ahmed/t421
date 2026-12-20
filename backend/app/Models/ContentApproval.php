<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One scholar's decision on one version of a content item. Cannot be changed once recorded. */
class ContentApproval extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['content_item_id', 'version', 'scholar_profile_id', 'decision', 'note', 'school'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A recorded review decision cannot be changed.'));
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(ScholarProfile::class, 'scholar_profile_id');
    }
}
