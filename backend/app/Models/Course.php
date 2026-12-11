<?php

namespace App\Models;

use App\Enums\CefrLevel;
use App\Enums\CohortStatus;
use App\Enums\CourseLevel;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => CourseLevel::class,
            'cefr_level' => CefrLevel::class,
            'price' => 'decimal:2',
            'outcomes_en' => 'array',
            'outcomes_ar' => 'array',
            'curriculum_codes' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function dialect(): BelongsTo
    {
        return $this->belongsTo(Dialect::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, CourseModule::class)
            ->orderBy('course_modules.sort')
            ->orderBy('lessons.sort');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function openCohorts(): HasMany
    {
        return $this->cohorts()
            ->where('status', CohortStatus::Open)
            ->where('starts_on', '>=', now()->subWeeks(2)->toDateString())
            ->orderBy('starts_on');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @param Builder<Course> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function vatAmount(): string
    {
        return bcmul((string) $this->price, bcdiv((string) config('lisan.vat_rate'), '100', 4), 2);
    }

    public function priceWithVat(): string
    {
        return bcadd((string) $this->price, $this->vatAmount(), 2);
    }

    /** @return list<string> */
    public function outcomes(): array
    {
        if (app()->getLocale() === 'ar' && filled($this->outcomes_ar)) {
            return $this->outcomes_ar;
        }

        return $this->outcomes_en ?? [];
    }
}
