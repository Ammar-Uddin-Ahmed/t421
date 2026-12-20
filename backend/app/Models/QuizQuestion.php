<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizQuestion extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['options' => 'array', 'correct_index' => 'integer'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** Options as `[['index' => 0, 'text' => '…'], …]` in the current locale (English fallback). */
    public function localizedOptions(): array
    {
        $locale = app()->getLocale();

        return collect($this->options)->values()->map(fn (array $option, int $index): array => [
            'index' => $index,
            'text' => filled($option[$locale] ?? null) ? $option[$locale] : ($option['en'] ?? ''),
        ])->all();
    }
}
