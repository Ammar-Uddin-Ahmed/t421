<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** A written board decision (sources, content policy, charter). Append-only: a change is a new resolution. */
class BoardResolution extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['reference', 'kind', 'title', 'summary', 'decided_on', 'votes', 'minutes_reference', 'recorded_by'];

    protected function casts(): array
    {
        return ['decided_on' => 'date', 'votes' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Board resolutions cannot be changed; record a new resolution.'));
        static::deleting(fn () => throw new LogicException('Board resolutions cannot be deleted.'));
    }
}
