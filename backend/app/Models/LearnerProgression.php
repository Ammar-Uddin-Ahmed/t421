<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** F-112: the end-of-year decision for one learner: promoted, retained or graduated. */
class LearnerProgression extends Model
{
    public const PROMOTED = 'promoted';

    public const RETAINED = 'retained';

    public const GRADUATED = 'graduated';

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function fromProgramme(): BelongsTo
    {
        return $this->belongsTo(GradeProgramme::class, 'from_programme_id');
    }

    public function toProgramme(): BelongsTo
    {
        return $this->belongsTo(GradeProgramme::class, 'to_programme_id');
    }
}
