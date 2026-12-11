<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A time an expert is free for a one-to-one session (F-110).
 *
 * @property int $id
 * @property int $expert_id
 * @property ?string $app
 * @property Carbon $starts_at
 * @property int $duration_minutes
 * @property string $status
 */
class ExpertSlot extends Model
{
    public const OPEN = 'open';

    public const HELD = 'held';

    public const BOOKED = 'booked';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['expert_id', 'app', 'starts_at', 'duration_minutes', 'status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'duration_minutes' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function expert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expert_id');
    }

    /** @return HasMany<ExpertBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(ExpertBooking::class);
    }

    /** The request or booking that holds this time, if any. @return HasOne<ExpertBooking, $this> */
    public function activeBooking(): HasOne
    {
        return $this->hasOne(ExpertBooking::class)->whereIn('status', [ExpertBooking::REQUESTED, ExpertBooking::CONFIRMED]);
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    /**
     * Open future times offered in the given app (its own or both apps); every app's times on the combined site (null).
     *
     * @param  Builder<ExpertSlot>  $query
     */
    public function scopeBookableIn(Builder $query, ?string $app): void
    {
        $query->where('status', self::OPEN)
            ->where('starts_at', '>', now())
            ->when($app !== null, fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('app')->orWhere('app', $app)));
    }
}
