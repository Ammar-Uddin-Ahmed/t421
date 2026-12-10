<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A caption track of a lesson video, as WebVTT (F-105). A track made by a machine, or not yet checked by a person,
 * stays a DRAFT and is labelled as one wherever it is shown.
 */
class LessonCaption extends Model
{
    public const LOCALES = ['en', 'ar'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_draft' => 'boolean'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
