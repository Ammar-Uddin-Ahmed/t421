<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A spoken Arabic accent/dialect a course teaches and a learner can prefer. */
class Dialect extends Model
{
    use HasLocalizedAttributes;

    /** Modern Standard Arabic (F-032): the written standard, offered beside the spoken dialects. */
    public const MSA = 'msa';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function isStandard(): bool
    {
        return $this->code === self::MSA;
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
