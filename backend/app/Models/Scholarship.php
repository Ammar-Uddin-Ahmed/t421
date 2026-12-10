<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F-098: an adult learner asks for help with the fee of one course; an administrator awards a percentage off or
 * declines. An award is used by the learner's next order for that course.
 */
class Scholarship extends Model
{
    public const PENDING = 'pending';

    public const AWARDED = 'awarded';

    public const DECLINED = 'declined';

    public const WITHDRAWN = 'withdrawn';

    public const USED = 'used';

    /** Statuses that still count as an open request for the same course. */
    public const OPEN = [self::PENDING, self::AWARDED];

    protected $attributes = ['status' => self::PENDING];

    protected $fillable = ['user_id', 'course_id', 'status', 'reason', 'percent', 'decided_by', 'decided_at', 'decision_note', 'order_id'];

    protected function casts(): array
    {
        return ['percent' => 'integer', 'decided_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
