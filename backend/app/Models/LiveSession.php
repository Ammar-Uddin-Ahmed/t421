<?php

namespace App\Models;

use App\Enums\LiveSessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class LiveSession extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'status' => LiveSessionStatus::class,
        ];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    /** Learners may join from 10 minutes before the start until the scheduled end. */
    public function isJoinable(): bool
    {
        if (in_array($this->status, [LiveSessionStatus::Cancelled, LiveSessionStatus::Ended], true)) {
            return false;
        }

        if ($this->status === LiveSessionStatus::Live) {
            return true;
        }

        return now()->between($this->starts_at->copy()->subMinutes(10), $this->endsAt());
    }

    public function isLiveNow(): bool
    {
        return $this->status === LiveSessionStatus::Live
            || ($this->status === LiveSessionStatus::Scheduled && now()->between($this->starts_at, $this->endsAt()));
    }

    /** @param Builder<LiveSession> $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereNotIn('status', [LiveSessionStatus::Cancelled, LiveSessionStatus::Ended])
            ->where('starts_at', '>=', now()->subHours(2))
            ->orderBy('starts_at');
    }
}
