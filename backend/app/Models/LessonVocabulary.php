<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One word or phrase in a lesson's vocabulary list (F-105). */
class LessonVocabulary extends Model
{
    use HasLocalizedAttributes;

    public $timestamps = false;

    protected $table = 'lesson_vocabulary';

    protected $guarded = ['id'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
