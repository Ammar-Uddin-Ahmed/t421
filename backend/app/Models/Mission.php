<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F-114: a time-boxed mission set by a teacher for one class, or by a parent for the family. Cooperative (everyone adds
 * to one shared goal) or in teams the teacher chooses. Digital recognition only: no prizes, no ranking of named learners,
 * no chat. `season` is a plain label (for example Ramadan); the title is written by the teacher or parent, never generated.
 */
class Mission extends Model
{
    public const COOPERATIVE = 'cooperative';

    public const TEAMS = 'teams';

    public const METRIC_LESSONS = 'lessons';

    public const METRIC_ACTIVE_DAYS = 'active_days';

    /** @var list<string> */
    public const SEASONS = ['ramadan', 'summer', 'winter', 'back_to_school'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'goal' => 'integer'];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(MissionTeam::class)->orderBy('id');
    }

    public function isFinished(): bool
    {
        return $this->ends_at->isPast();
    }

    /** Started and not ended more than 30 days ago. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('starts_at', '<=', now())->where('ends_at', '>=', now()->subDays(30));
    }
}
