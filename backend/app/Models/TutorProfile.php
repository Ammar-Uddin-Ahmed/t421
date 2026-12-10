<?php

namespace App\Models;

use App\Enums\Madhhab;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A teacher's profile (F-062). A teacher is verified by an administrator against checked credentials; only a
 * verified teacher can be given a group or review content.
 */
class TutorProfile extends Model
{
    use HasLocalizedAttributes;

    public const PENDING = 'pending';

    public const VERIFIED = 'verified';

    public const REJECTED = 'rejected';

    public const SUSPENDED = 'suspended';

    /** Every checked credential has expired; set by the daily job (lisan:check-teacher-credentials). */
    public const LAPSED = 'lapsed';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['verification_status' => self::PENDING];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['specialties' => 'array', 'spoken_languages' => 'array', 'verified_at' => 'datetime', 'madhhab' => Madhhab::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(TutorCredential::class)->orderByDesc('id');
    }

    /**
     * Verified by an administrator and not lapsed: a teacher whose checked credentials have all expired stops counting
     * as verified at once, before the daily job records it. Teachers with no credential on file are judged by status.
     */
    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFIED && ! $this->credentialsLapsed();
    }

    /** True when the teacher has checked credentials and every one of them has expired. */
    public function credentialsLapsed(): bool
    {
        $checked = $this->credentials()->where('status', 'verified');

        return $checked->exists() && ! $this->credentials()->valid()->exists();
    }
}
