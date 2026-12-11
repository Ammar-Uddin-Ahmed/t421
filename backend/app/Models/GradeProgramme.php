<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** F-112: a grade or programme of an institution (Grade 1, Grade 2, ...). `sort` is the order learners progress in. */
class GradeProgramme extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    /** The programme learners move to when promoted, or null for the last one (they graduate). */
    public function next(): ?self
    {
        return self::query()->where('institution_id', $this->institution_id)
            ->where(fn ($q) => $q->where('sort', '>', $this->sort)->orWhere(fn ($w) => $w->where('sort', $this->sort)->where('id', '>', $this->id)))
            ->orderBy('sort')->orderBy('id')->first();
    }
}
