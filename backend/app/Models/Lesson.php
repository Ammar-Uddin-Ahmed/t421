<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lesson extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_preview' => 'boolean', 'chapters' => 'array', 'objectives_en' => 'array', 'objectives_ar' => 'array'];
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    public function phrases(): HasMany
    {
        return $this->hasMany(LessonPhrase::class)->orderBy('sort')->orderBy('id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    /** F-113: lessons (in this or another course) the learner must have completed before this one can be completed. */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'lesson_prerequisites', 'lesson_id', 'required_lesson_id');
    }

    /**
     * F-113: learning objectives in the current language, English when the Arabic list is empty.
     *
     * @return list<string>
     */
    public function objectives(): array
    {
        if (app()->getLocale() === 'ar' && filled($this->objectives_ar)) {
            return $this->objectives_ar;
        }

        return $this->objectives_en ?? [];
    }
}
