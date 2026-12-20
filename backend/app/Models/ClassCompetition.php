<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A teacher-run competition between classes (F-083). Scores are per class, never per named learner. */
class ClassCompetition extends Model
{
    protected $guarded = ['id', 'created_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cohorts(): BelongsToMany
    {
        return $this->belongsToMany(Cohort::class);
    }

    /** Running now or finished in the last 14 days, so learners can still see the final result. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())->where('ends_at', '>=', now()->subDays(14));
    }

    public function isFinished(): bool
    {
        return $this->ends_at->isPast();
    }
}
