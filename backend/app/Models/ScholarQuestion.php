<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's question for a human scholar (F-061). AI never answers these. */
class ScholarQuestion extends Model
{
    protected $fillable = ['asker_id', 'app', 'area', 'language', 'question'];

    protected function casts(): array
    {
        return ['answered_at' => 'datetime'];
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asker_id');
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(ScholarProfile::class, 'scholar_profile_id');
    }
}
