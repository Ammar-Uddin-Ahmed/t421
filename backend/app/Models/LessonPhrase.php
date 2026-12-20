<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Database\Factories\LessonPhraseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One spoken phrase in a lesson (the idea, independent of accent). */
class LessonPhrase extends Model
{
    /** @use HasFactory<LessonPhraseFactory> */
    use HasFactory, HasLocalizedAttributes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(function (LessonPhrase $phrase): void {
            if ($phrase->wasChanged(['meaning_en', 'meaning_ar', 'tip_en', 'tip_ar'])) {
                PhraseVariant::revertToDraft(PhraseVariant::query()->where('lesson_phrase_id', $phrase->id));
            }
        });
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(PhraseVariant::class);
    }
}
