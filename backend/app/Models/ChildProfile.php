<?php

namespace App\Models;

use App\Enums\AgeBand;
use App\Services\ConsentService;
use Database\Factories\ChildProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChildProfile extends Model
{
    /** @use HasFactory<ChildProfileFactory> */
    use HasFactory;

    protected $guarded = ['id', 'guardian_id', 'learner_id'];

    /** Mirrors the column defaults so a freshly created profile is complete. Children are never listed by default. */
    protected $attributes = [
        'locale' => 'en',
        'show_on_leaderboard' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'age_band' => AgeBand::class,
            'show_on_leaderboard' => 'boolean',
        ];
    }

    public function readingPosition(): HasOne
    {
        return $this->hasOne(ChildReadingPosition::class);
    }

    public function progressEvents(): HasMany
    {
        return $this->hasMany(ChildProgressEvent::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(GuardianConsent::class);
    }

    /** Active consent for the current policy version, not withdrawn. Anything that touches a child's data needs it. */
    public function hasActiveConsent(): bool
    {
        return app(ConsentService::class)->activeFor($this) !== null;
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    /** F-071: the child's own learner account, linked by staff (parents cannot link one until the verification method is chosen). */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }
}
