<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** F-072: a school, university or employer that runs cohorts with us and sees them in the institution portal. */
class Institution extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Institution $institution): void {
            $institution->sourced_id ??= (string) Str::uuid();
        });
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    /** F-112 */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class)->orderByDesc('starts_on');
    }

    /** F-112, in progression order. */
    public function gradeProgrammes(): HasMany
    {
        return $this->hasMany(GradeProgramme::class)->orderBy('sort')->orderBy('id');
    }

    public function boardLabel(): ?string
    {
        $label = config('lisan.curriculum_boards.'.$this->curriculum_board);

        return $label ? __($label) : null;
    }
}
