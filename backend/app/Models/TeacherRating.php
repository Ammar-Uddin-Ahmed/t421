<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F-111: a learner's rating of a teacher or scholar after a live class, a graded assignment or an expert session.
 * Stars count at once; a written comment is shown to the teacher only after a moderator approves it, and never with the
 * learner's name.
 */
class TeacherRating extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const HIDDEN = 'hidden';

    public const SUBJECT_LIVE_SESSION = 'live_session';

    public const SUBJECT_ASSIGNMENT = 'assignment';

    public const SUBJECT_EXPERT_BOOKING = 'expert_booking';

    /** @var list<string> */
    public const SUBJECTS = [self::SUBJECT_LIVE_SESSION, self::SUBJECT_ASSIGNMENT, self::SUBJECT_EXPERT_BOOKING];

    protected $guarded = ['id'];

    protected $attributes = ['status' => self::PENDING];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['stars' => 'integer', 'moderated_at' => 'datetime'];
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /** Ratings that count in averages: every rating except those a moderator hid. */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', '!=', self::HIDDEN);
    }
}
