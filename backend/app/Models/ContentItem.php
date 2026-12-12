<?php

namespace App\Models;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One piece of religious content. Change it only through App\Services\ContentReviewService: editing creates a new
 * version and needs fresh scholar approval before it can be published again.
 */
class ContentItem extends Model
{
    /** Mirrors the column defaults so a new item is complete without a refresh. */
    protected $attributes = ['status' => 'draft', 'version' => 1, 'audience' => 'all', 'depicts' => 'none', 'is_demo' => false];

    protected $guarded = ['id', 'status', 'version', 'published_by', 'published_at', 'submitted_at', 'withdrawn_at', 'withdrawn_reason', 'ai_draft', 'ai_checks', 'content_import_id'];

    protected function casts(): array
    {
        return [
            'area' => ContentArea::class,
            'status' => ContentStatus::class,
            'body' => 'array',
            'schools' => 'array',
            'is_demo' => 'boolean',
            'ai_draft' => 'array',
            'ai_checks' => 'array',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class, 'content_source_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ContentItemVersion::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ContentReport::class);
    }

    /** Approvals given to the current version. */
    public function currentApprovals(): HasMany
    {
        return $this->approvals()->where('version', $this->version)->where('decision', 'approve');
    }

    /** Written as a first draft by the AI ("Draft with AI", F-063); scholars review it like any other item. */
    public function isAiDraft(): bool
    {
        return $this->ai_draft !== null;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published);
    }

    /**
     * F-104: items the given app shows. `app` is null for both apps; the combined site shows every item.
     *
     * @param  Builder<ContentItem>  $query
     */
    public function scopeVisibleIn(Builder $query, string $appKey): Builder
    {
        return $query->when(in_array($appKey, ['pro', 'quran'], true), fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('app')->orWhere('app', $appKey)));
    }

    /** F-104: true when the given app ('pro', 'quran', 'combined') shows this item. */
    public function isVisibleIn(string $appKey): bool
    {
        return ! in_array($appKey, ['pro', 'quran'], true) || $this->app === null || $this->app === $appKey;
    }
}
