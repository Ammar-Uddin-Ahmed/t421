<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One qualification of a teacher (F-062), checked by an administrator. Only where the document is kept is stored. */
class TutorCredential extends Model
{
    public const KINDS = ['degree', 'ijazah', 'certificate', 'licence', 'other'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'year' => 'integer', 'expires_on' => 'date'];
    }

    /** Expired from the day after its expiry date. A credential with no expiry date never expires. */
    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->lt(today());
    }

    /** @param  Builder<self>  $query */
    public function scopeValid($query): void
    {
        $query->where('status', 'verified')->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', today()));
    }

    public function tutorProfile(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
