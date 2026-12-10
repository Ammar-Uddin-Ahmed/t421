<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lesson extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = ['id'];

    /** Changing any of these after a review sends the lesson back to unreviewed (F-039). */
    public const REVIEWED_FIELDS = ['title_en', 'title_ar', 'content_en', 'content_ar', 'video_url'];

    protected static function booted(): void
    {
        static::saving(function (Lesson $lesson): void {
            if ($lesson->exists && $lesson->reviewed_at !== null && ! $lesson->isDirty('reviewed_at') && $lesson->isDirty(self::REVIEWED_FIELDS)) {
                $lesson->reviewed_by = null;
                $lesson->reviewed_at = null;
            }
        });
    }

    /** Records who checked the lesson. Only an admin or a content reviewer may. */
    public function markReviewedBy(User $user): void
    {
        abort_unless($user->canReviewContent(), 403);
        $this->forceFill(['reviewed_by' => $user->id, 'reviewed_at' => now()])->save();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_preview' => 'boolean', 'is_demo' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    public function phrases(): HasMany
    {
        return $this->hasMany(LessonPhrase::class)->orderBy('sort')->orderBy('id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(LessonChapter::class)->orderBy('starts_at')->orderBy('sort');
    }

    public function captions(): HasMany
    {
        return $this->hasMany(LessonCaption::class);
    }

    public function vocabulary(): HasMany
    {
        return $this->hasMany(LessonVocabulary::class)->orderBy('sort')->orderBy('id');
    }

    /** The teacher or reviewer who checked this lesson (F-039); null while it is unchecked. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }
}
