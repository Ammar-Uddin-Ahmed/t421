<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A learner's request for an expert's time, and its outcome (F-110).
 *
 * @property int $id
 * @property int $expert_slot_id
 * @property int $learner_id
 * @property string $topic
 * @property string $status
 * @property ?string $decline_reason
 * @property ?string $room_name
 * @property ?string $join_url
 * @property ?Carbon $decided_at
 * @property ?Carbon $cancelled_at
 * @property-read ExpertSlot $slot
 * @property-read User $learner
 */
class ExpertBooking extends Model
{
    public const REQUESTED = 'requested';

    public const CONFIRMED = 'confirmed';

    public const DECLINED = 'declined';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['expert_slot_id', 'learner_id', 'topic', 'status', 'decline_reason', 'room_name', 'join_url', 'decided_at', 'cancelled_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<ExpertSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(ExpertSlot::class, 'expert_slot_id');
    }

    /** @return BelongsTo<User, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /** Joinable from ten minutes before the start until the end, once confirmed (as live classes). */
    public function isJoinable(): bool
    {
        return $this->status === self::CONFIRMED
            && now()->between($this->slot->starts_at->copy()->subMinutes(10), $this->slot->endsAt());
    }
}
