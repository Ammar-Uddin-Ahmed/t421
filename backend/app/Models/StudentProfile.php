<?php

namespace App\Models;

use App\Enums\AgeBand;
use App\Enums\Gender;
use App\Enums\LearnerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'learner_type' => LearnerType::class,
            'age_band' => AgeBand::class,
            'gender' => Gender::class,
            // Deprecated and unused: kept only until the owner approves dropping it (see the add_age_band migration).
            'date_of_birth' => 'date',
            'last_activity_on' => 'date',
            'show_on_leaderboard' => 'boolean',
            'quiet_mode' => 'boolean',
            'grace_days_enabled' => 'boolean',
            'daily_goal' => 'integer',
            'show_transliteration' => 'boolean',
            'show_tashkeel' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dialect(): BelongsTo
    {
        return $this->belongsTo(Dialect::class);
    }

    public function preferredTrack(): BelongsTo
    {
        return $this->belongsTo(Track::class, 'preferred_track_id');
    }
}
