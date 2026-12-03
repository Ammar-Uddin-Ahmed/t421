<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Database\Factories\PhraseWordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A word-by-word gloss. It is shown only with its variant, so it follows the variant's review. */
class PhraseWord extends Model
{
    /** @use HasFactory<PhraseWordFactory> */
    use HasFactory, HasLocalizedAttributes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        $revert = fn (PhraseWord $word) => PhraseVariant::revertToDraft(PhraseVariant::query()->whereKey($word->phrase_variant_id));

        static::created($revert);
        static::updated(function (PhraseWord $word) use ($revert): void {
            if ($word->wasChanged(['text_ar', 'gloss_en', 'gloss_ar'])) {
                $revert($word);
            }
        });
        static::deleted($revert);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(PhraseVariant::class, 'phrase_variant_id');
    }
}
