<?php

namespace App\Models;

use App\Exceptions\PhraseReviewException;
use Database\Factories\PhraseVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A phrase in one accent. Learners only ever see published variants, and a variant cannot be
 * published without a reviewer who may review content (guarded here and by a PostgreSQL CHECK constraint).
 */
class PhraseVariant extends Model
{
    /** @use HasFactory<PhraseVariantFactory> */
    use HasFactory;

    public const DRAFT = 'draft';

    public const IN_REVIEW = 'in_review';

    public const PUBLISHED = 'published';

    /** Editing any of these on a published variant sends it back to draft. */
    public const REVIEWED_CONTENT = ['text_ar', 'transliteration', 'audio_path'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (PhraseVariant $variant): void {
            if ($variant->exists && $variant->getOriginal('status') === self::PUBLISHED
                && $variant->status === self::PUBLISHED && $variant->isDirty(self::REVIEWED_CONTENT)) {
                $variant->forceFill(self::draftAttributes());
            }

            if ($variant->status !== self::PUBLISHED) {
                return;
            }

            $reviewer = $variant->reviewed_by ? User::query()->with('tutorProfile')->find($variant->reviewed_by) : null;

            if ($reviewer === null || $variant->reviewed_at === null || ! $reviewer->canReviewContent()) {
                throw PhraseReviewException::reviewerRequired();
            }
        });
    }

    /** @return array<string, mixed> */
    public static function draftAttributes(): array
    {
        return [
            'status' => self::DRAFT,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'reviewer_credential_en' => null,
            'reviewer_credential_ar' => null,
        ];
    }

    /** Sends published variants back to draft without firing model events. Returns how many changed. */
    public static function revertToDraft(Builder $variants): int
    {
        return $variants->published()->toBase()->update(self::draftAttributes() + ['updated_at' => now()]);
    }

    public function phrase(): BelongsTo
    {
        return $this->belongsTo(LessonPhrase::class, 'lesson_phrase_id');
    }

    public function dialect(): BelongsTo
    {
        return $this->belongsTo(Dialect::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function words(): HasMany
    {
        return $this->hasMany(PhraseWord::class)->orderBy('position');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }
}
