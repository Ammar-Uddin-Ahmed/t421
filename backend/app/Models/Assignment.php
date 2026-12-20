<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A task a tutor sets for one cohort (F-070). Learners submit once; the tutor grades with a score and feedback. */
class Assignment extends Model
{
    protected $guarded = ['id'];

    /** @var array<string, mixed> Same defaults as the table, so a new model is visible before it is reloaded. */
    protected $attributes = ['is_published' => true, 'max_score' => 100];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'is_published' => 'boolean', 'max_score' => 'integer'];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /** @param  Builder<Assignment>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }
}
