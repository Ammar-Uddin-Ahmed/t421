<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent's cooperative weekly goal (F-082): learning days for the whole family, never a ranking. */
class FamilyChallenge extends Model
{
    protected $guarded = ['id', 'guardian_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'goal_days' => 'integer'];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }
}
