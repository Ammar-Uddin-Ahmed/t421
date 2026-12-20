<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's bookmark on one ayah, with an optional private note (F-012). Notes are never kept for child accounts. */
class QuranBookmark extends Model
{
    protected $fillable = ['surah', 'ayah', 'note'];

    protected function casts(): array
    {
        return ['surah' => 'integer', 'ayah' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
