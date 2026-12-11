<?php

namespace App\Models;

use App\Enums\AppScope;
use App\Enums\CefrLevel;
use App\Enums\CohortStatus;
use App\Enums\CourseLevel;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
            'app_scope' => AppScope::class,
            'level' => CourseLevel::class,
            'cefr_level' => CefrLevel::class,
            'price' => 'decimal:2',
            'outcomes_en' => 'array',
            'outcomes_ar' => 'array',
            'curriculum_codes' => 'array',
            'is_published' => 'boolean',
            'is_demo' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** F-104: a course without an explicit app scope belongs to the app of its track. */
    protected static function booted(): void
    {
        static::saving(function (Course $course): void {
            if ($course->getAttribute('app_scope') === null) {
                $trackCode = Track::query()->whereKey($course->track_id)->value('code');
                $course->app_scope = in_array($trackCode, [Track::PRO, Track::QURAN], true) ? $trackCode : AppScope::Both->value;
            }
        });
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

    /** F-113: courses a learner must have completed before enrolling in this one. */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'course_id', 'required_course_id');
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
        $query->where('is_published', true)->when(app()->isProduction(), fn (Builder $q) => $q->where('is_demo', false));
    }

    /** Published, and not a DEMO course in production (F-030, F-031, F-032): the rule for opening a course page. */
    public function isListed(): bool
    {
        return $this->is_published && ! ($this->is_demo && app()->isProduction());
    }

    /**
     * F-104: courses the given app shows (pro: pro and both; quran: quran and both; combined: all).
     *
     * @param  Builder<Course>  $query
     */
    public function scopeVisibleIn(Builder $query, string $appKey): void
    {
        $values = AppScope::valuesFor($appKey);
        $query->when($values !== null, fn (Builder $q) => $q->whereIn($q->qualifyColumn('app_scope'), $values));
    }

    /** F-104: true when the given app ('pro', 'quran', 'combined') shows this course. */
    public function isVisibleIn(string $appKey): bool
    {
        $values = AppScope::valuesFor($appKey);

        return $values === null || in_array($this->app_scope?->value ?? AppScope::Both->value, $values, true);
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
