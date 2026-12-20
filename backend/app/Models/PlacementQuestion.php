<?php

namespace App\Models;

use App\Enums\CefrLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A placement test question (F-034), written and reviewed by staff. */
class PlacementQuestion extends Model
{
    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_published' => false, 'sort' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cefr_level' => CefrLevel::class, 'options' => 'array', 'is_published' => 'boolean', 'correct_index' => 'integer'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function tr(string $field): string
    {
        return (string) ($this->{$field.'_'.app()->getLocale()} ?: $this->{$field.'_en'});
    }
}
