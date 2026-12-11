<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One self-graded memorisation check: a hidden-verse or random-start test, or a surah revision (F-019, F-021). */
class HifzAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id', 'user_id', 'child_profile_id'];

    protected function casts(): array
    {
        return ['surah' => 'integer', 'ayah' => 'integer', 'created_at' => 'datetime'];
    }
}
