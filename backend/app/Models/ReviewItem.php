<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One item in a learner's spaced-repetition queue (F-040). */
class ReviewItem extends Model
{
    public const TYPE_PHRASE = 'phrase';

    protected $guarded = ['id', 'user_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['ease' => 2.5, 'interval_days' => 0, 'repetitions' => 0, 'lapses' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ease' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'lapses' => 'integer',
            'due_on' => 'date',
            'last_reviewed_at' => 'datetime',
        ];
    }
}
