<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An adult learner's star rating of a teacher who taught them (F-062). Stars only: no text to moderate. */
class TutorRating extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['stars' => 'integer'];
    }
}
