<?php

namespace App\Models;

use App\Enums\CredentialStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A credential a tutor submitted for checking (F-062). Only staff change its status. */
class TutorCredential extends Model
{
    public const KINDS = ['teaching_certificate', 'degree', 'language', 'ijazah', 'other'];

    protected $guarded = ['id', 'tutor_id', 'status', 'reviewed_by', 'reviewed_at', 'review_notes'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => CredentialStatus::class, 'issued_on' => 'date', 'expires_on' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function isCurrent(): bool
    {
        return $this->status === CredentialStatus::Verified && ($this->expires_on === null || $this->expires_on->isFuture());
    }
}
