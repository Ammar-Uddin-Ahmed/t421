<?php

namespace App\Models;

use App\Enums\Madhhab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A scholar's profile (F-094). Only a verified scholar can review content or answer questions. */
class ScholarProfile extends Model
{
    public const PENDING = 'pending';

    public const VERIFIED = 'verified';

    public const REJECTED = 'rejected';

    public const SUSPENDED = 'suspended';

    protected $attributes = ['verification_status' => 'pending', 'publish_profile' => false];

    protected $fillable = ['user_id', 'display_name', 'madhhab', 'specialisations', 'qualifications', 'institution', 'languages', 'board_role', 'publish_profile'];

    protected function casts(): array
    {
        return ['madhhab' => Madhhab::class, 'specialisations' => 'array', 'languages' => 'array', 'publish_profile' => 'boolean', 'verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFIED && (bool) $this->user?->is_active;
    }

    public function covers(string $specialisation): bool
    {
        return in_array($specialisation, (array) $this->specialisations, true);
    }
}
