<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ExpertBooking;
use App\Models\ExpertSlot;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F-110 expert booking. Experts are teachers; they publish free times, adult learners request one with a short topic,
 * and the expert confirms or declines. Free for now (owner decision 2026-12-10, prices wait for F-098). A confirmed
 * booking gets its own video room from the live provider (Jitsi). Child accounts are always refused. Every step is
 * written to the audit log.
 */
class ExpertBookingService
{
    /** Requests one learner may have waiting at a time. */
    public const MAX_PENDING_REQUESTS = 3;

    /** Weeks a repeating time may be offered ahead. */
    public const MAX_WEEKS = 12;

    /**
     * Offer a time, optionally repeated weekly. Times that clash with the expert's own times are skipped.
     *
     * @return list<ExpertSlot>
     */
    public function offer(User $expert, Carbon $startsAt, int $durationMinutes, ?string $app, int $weeks = 1): array
    {
        if (! $expert->isTutor() && ! $expert->isAdmin()) {
            throw new AuthorizationException(__('Only teachers can offer expert sessions.'));
        }
        if ($startsAt->isPast()) {
            throw ValidationException::withMessages(['starts_at' => __('Choose a time in the future.')]);
        }
        if ($durationMinutes < 15 || $durationMinutes > 120) {
            throw ValidationException::withMessages(['duration_minutes' => __('A session lasts between 15 and 120 minutes.')]);
        }
        if ($app !== null && ! in_array($app, ['pro', 'quran'], true)) {
            throw ValidationException::withMessages(['app' => __('Choose Lisan Pro, Lisan Quran or both.')]);
        }
        $weeks = max(1, min(self::MAX_WEEKS, $weeks));

        return DB::transaction(function () use ($expert, $startsAt, $durationMinutes, $app, $weeks): array {
            $created = [];
            for ($week = 0; $week < $weeks; $week++) {
                $start = $startsAt->copy()->addWeeks($week);
                $end = $start->copy()->addMinutes($durationMinutes);
                if ($this->clashes($expert, $start, $end)) {
                    continue;
                }
                $created[] = ExpertSlot::query()->create([
                    'expert_id' => $expert->id, 'app' => $app, 'starts_at' => $start, 'duration_minutes' => $durationMinutes, 'status' => ExpertSlot::OPEN,
                ]);
            }
            if ($created === []) {
                throw ValidationException::withMessages(['starts_at' => __('You already offer a time that overlaps this one.')]);
            }
            AuditLog::record($expert, 'expert.slots.offered', $created[0], ['count' => count($created)]);

            return $created;
        });
    }

    /** Withdraw a time. A waiting request is declined and a confirmed booking is cancelled, with the reason given. */
    public function withdraw(User $expert, ExpertSlot $slot, string $reason): ExpertSlot
    {
        $this->assertOwns($expert, $slot);
        if ($slot->status === ExpertSlot::CANCELLED || $slot->starts_at->isPast()) {
            throw ValidationException::withMessages(['slot' => __('This time can no longer be changed.')]);
        }

        return DB::transaction(function () use ($expert, $slot, $reason): ExpertSlot {
            $booking = $slot->activeBooking;
            if ($booking) {
                $booking->update([
                    'status' => $booking->status === ExpertBooking::REQUESTED ? ExpertBooking::DECLINED : ExpertBooking::CANCELLED,
                    'decline_reason' => $reason, 'decided_at' => now(), 'cancelled_at' => $booking->status === ExpertBooking::CONFIRMED ? now() : null,
                ]);
            }
            $slot->update(['status' => ExpertSlot::CANCELLED]);
            AuditLog::record($expert, 'expert.slot.withdrawn', $slot, ['reason' => $reason, 'booking_id' => $booking?->id]);

            return $slot;
        });
    }

    /** A learner asks for an open time. The time is held until the expert decides. */
    public function request(User $learner, ExpertSlot $slot, string $topic): ExpertBooking
    {
        $this->assertAdult($learner);
        if ($slot->expert_id === $learner->id) {
            throw ValidationException::withMessages(['slot' => __('You cannot book your own time.')]);
        }
        $pending = ExpertBooking::query()->where('learner_id', $learner->id)->where('status', ExpertBooking::REQUESTED)->count();
        if ($pending >= self::MAX_PENDING_REQUESTS) {
            throw ValidationException::withMessages(['slot' => __('You already have :count requests waiting. Wait for an answer or cancel one first.', ['count' => $pending])]);
        }

        return DB::transaction(function () use ($learner, $slot, $topic): ExpertBooking {
            /** @var ExpertSlot $locked */
            $locked = ExpertSlot::query()->lockForUpdate()->findOrFail($slot->id);
            if ($locked->status !== ExpertSlot::OPEN || ! $locked->starts_at->isFuture()) {
                throw ValidationException::withMessages(['slot' => __('This time is no longer free. Please choose another.')]);
            }
            $locked->update(['status' => ExpertSlot::HELD]);
            $booking = ExpertBooking::query()->create([
                'expert_slot_id' => $locked->id, 'learner_id' => $learner->id, 'topic' => trim($topic), 'status' => ExpertBooking::REQUESTED,
            ]);
            AuditLog::record($learner, 'expert.booking.requested', $booking);

            return $booking;
        });
    }

    /** The expert accepts a request; the booking gets its video room. */
    public function confirm(User $expert, ExpertBooking $booking): ExpertBooking
    {
        $slot = $booking->slot;
        $this->assertOwns($expert, $slot);
        $this->assertWaiting($booking);

        return DB::transaction(function () use ($expert, $booking, $slot): ExpertBooking {
            $room = 'Lisan-Expert-'.$booking->id.'-'.Str::lower(Str::random(8));
            $booking->update([
                'status' => ExpertBooking::CONFIRMED, 'decided_at' => now(), 'room_name' => $room,
                'join_url' => 'https://'.config('lisan.live.jitsi_domain').'/'.$room,
            ]);
            $slot->update(['status' => ExpertSlot::BOOKED]);
            AuditLog::record($expert, 'expert.booking.confirmed', $booking);

            return $booking;
        });
    }

    /** The expert turns a request down; the time is free again. */
    public function decline(User $expert, ExpertBooking $booking, string $reason): ExpertBooking
    {
        $slot = $booking->slot;
        $this->assertOwns($expert, $slot);
        $this->assertWaiting($booking);

        return DB::transaction(function () use ($expert, $booking, $slot, $reason): ExpertBooking {
            $booking->update(['status' => ExpertBooking::DECLINED, 'decline_reason' => $reason, 'decided_at' => now()]);
            $slot->update(['status' => ExpertSlot::OPEN]);
            AuditLog::record($expert, 'expert.booking.declined', $booking, ['reason' => $reason]);

            return $booking;
        });
    }

    /** The learner cancels a request or a booking before it starts; the time is free again. */
    public function cancel(User $learner, ExpertBooking $booking): ExpertBooking
    {
        if ($booking->learner_id !== $learner->id) {
            throw new AuthorizationException(__('This is not your booking.'));
        }
        if (! in_array($booking->status, [ExpertBooking::REQUESTED, ExpertBooking::CONFIRMED], true) || ! $booking->slot->starts_at->isFuture()) {
            throw ValidationException::withMessages(['booking' => __('This booking can no longer be cancelled.')]);
        }

        return DB::transaction(function () use ($learner, $booking): ExpertBooking {
            $booking->update(['status' => ExpertBooking::CANCELLED, 'cancelled_at' => now()]);
            $booking->slot->update(['status' => ExpertSlot::OPEN]);
            AuditLog::record($learner, 'expert.booking.cancelled', $booking);

            return $booking;
        });
    }

    /** The room link for the learner or the expert, from ten minutes before the start until the end. */
    public function joinUrl(User $user, ExpertBooking $booking): string
    {
        $this->assertAdult($user);
        $isParticipant = $booking->learner_id === $user->id || $booking->slot->expert_id === $user->id || $user->isAdmin();
        if (! $isParticipant) {
            throw new AuthorizationException(__('This is not your booking.'));
        }
        if (! $booking->isJoinable()) {
            throw ValidationException::withMessages(['booking' => __('You can join from ten minutes before the start.')]);
        }

        $config = http_build_query([
            'userInfo.displayName' => '"'.$user->name.'"',
            'config.prejoinPageEnabled' => 'false',
            'config.defaultLanguage' => '"'.($user->locale ?? 'en').'"',
        ], '', '&', PHP_QUERY_RFC3986);

        return $booking->join_url.'#'.$config;
    }

    /**
     * Experts with open future times in this app, soonest first.
     *
     * @return list<array{id: int, name: string, headline: ?string, bio: ?string, languages: list<string>, next_slot_at: string, open_slots: int}>
     */
    public function experts(?string $app): array
    {
        $slots = ExpertSlot::query()->bookableIn($app)->orderBy('starts_at')->get(['expert_id', 'starts_at']);
        if ($slots->isEmpty()) {
            return [];
        }
        $experts = User::query()->with('tutorProfile')->whereIn('id', $slots->pluck('expert_id')->unique())->get()->keyBy('id');
        $arabic = app()->getLocale() === 'ar';

        return $slots->groupBy('expert_id')
            ->filter(fn ($group, $expertId): bool => $experts->has($expertId))
            ->map(function ($group, $expertId) use ($experts, $arabic): array {
                $expert = $experts[$expertId];
                $profile = $expert->tutorProfile;

                return [
                    'id' => $expert->id,
                    'name' => $expert->name,
                    'headline' => $profile ? (($arabic ? $profile->headline_ar : null) ?: $profile->headline_en) : null,
                    'bio' => $profile ? (($arabic ? $profile->bio_ar : null) ?: $profile->bio_en) : null,
                    'languages' => array_values((array) ($profile?->spoken_languages ?? [])),
                    'next_slot_at' => $group->first()->starts_at->toIso8601String(),
                    'open_slots' => $group->count(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * An expert's open future times in this app.
     *
     * @return list<array{id: int, starts_at: string, duration_minutes: int}>
     */
    public function openSlots(User $expert, ?string $app): array
    {
        return ExpertSlot::query()->bookableIn($app)->where('expert_id', $expert->id)->orderBy('starts_at')->limit(60)->get()
            ->map(fn (ExpertSlot $slot): array => ['id' => $slot->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'duration_minutes' => $slot->duration_minutes])
            ->all();
    }

    /**
     * The learner's bookings, upcoming first, then the last 20 past ones.
     *
     * @return list<array<string, mixed>>
     */
    public function forLearner(User $learner): array
    {
        return ExpertBooking::query()->with('slot.expert')->where('learner_id', $learner->id)->latest('id')->limit(40)->get()
            ->sortBy(fn (ExpertBooking $b): array => [$b->slot->starts_at->isPast() ? 1 : 0, $b->slot->starts_at->isPast() ? -$b->slot->starts_at->timestamp : $b->slot->starts_at->timestamp])
            ->values()
            ->map(fn (ExpertBooking $b): array => $this->present($b))
            ->all();
    }

    /** @return array<string, mixed> */
    public function present(ExpertBooking $booking): array
    {
        $slot = $booking->slot;

        return [
            'id' => $booking->id,
            'status' => $booking->status,
            'topic' => $booking->topic,
            'decline_reason' => $booking->decline_reason,
            'expert' => ['id' => $slot->expert->id, 'name' => $slot->expert->name],
            'starts_at' => $slot->starts_at->toIso8601String(),
            'ends_at' => $slot->endsAt()->toIso8601String(),
            'duration_minutes' => $slot->duration_minutes,
            'is_joinable' => $booking->isJoinable(),
            'can_cancel' => in_array($booking->status, [ExpertBooking::REQUESTED, ExpertBooking::CONFIRMED], true) && $slot->starts_at->isFuture(),
        ];
    }

    /** The app whose times a site or app shows: pro, quran, or null (all) on the combined site. */
    public static function appFor(AppProfile $profile): ?string
    {
        return in_array($profile->key(), ['pro', 'quran'], true) ? $profile->key() : null;
    }

    private function clashes(User $expert, Carbon $start, Carbon $end): bool
    {
        return ExpertSlot::query()->where('expert_id', $expert->id)->where('status', '!=', ExpertSlot::CANCELLED)
            ->where('starts_at', '<', $end)
            ->where('starts_at', '>', $start->copy()->subMinutes(120))
            ->get(['starts_at', 'duration_minutes'])
            ->contains(fn (ExpertSlot $s): bool => $s->endsAt()->greaterThan($start));
    }

    private function assertAdult(User $user): void
    {
        if ($user->isMinor()) {
            throw new AuthorizationException(__('Expert sessions are not available for child accounts.'));
        }
    }

    private function assertOwns(User $expert, ExpertSlot $slot): void
    {
        if ($slot->expert_id !== $expert->id && ! $expert->isAdmin()) {
            throw new AuthorizationException(__('This is not your time.'));
        }
    }

    private function assertWaiting(ExpertBooking $booking): void
    {
        if ($booking->status !== ExpertBooking::REQUESTED) {
            throw ValidationException::withMessages(['booking' => __('This request has already been answered.')]);
        }
        if (! $booking->slot->starts_at->isFuture()) {
            throw ValidationException::withMessages(['booking' => __('This time has already passed.')]);
        }
    }
}
