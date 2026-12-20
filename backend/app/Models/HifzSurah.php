<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * How much of one surah a learner has memorised and when it is next due for revision (F-021). The learner is a learner
 * account (user_id) or a guardian-managed child profile (child_profile_id). Scheduled by App\Services\HifzService.
 */
class HifzSurah extends Model
{
    protected $guarded = ['id', 'user_id', 'child_profile_id'];

    protected function casts(): array
    {
        return [
            'surah' => 'integer',
            'memorised_to' => 'integer',
            'ease' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'lapses' => 'integer',
            'due_on' => 'date',
            'last_reviewed_at' => 'datetime',
        ];
    }
}
