<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One change to a feature flag. Append-only: the model refuses updates and deletes. */
class FeatureFlagAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['key', 'app', 'old_value', 'new_value', 'environment', 'user_id', 'actor', 'reason', 'approval_reference', 'counsel_reference'];

    protected function casts(): array
    {
        return ['old_value' => 'boolean', 'new_value' => 'boolean', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Feature flag audit rows cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Feature flag audit rows cannot be deleted.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
