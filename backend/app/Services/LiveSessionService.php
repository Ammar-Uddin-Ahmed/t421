<?php

namespace App\Services;

use App\Enums\LiveSessionStatus;
use App\Models\Cohort;
use App\Models\LiveSession;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Weekly live classes. The video engine is pluggable (CTO decision pending: Zoom / Meet / Agora / Jitsi);
 * the MVP uses Jitsi Meet rooms, which need no API keys.
 */
class LiveSessionService
{
    public function schedule(Cohort $cohort, Carbon $startsAt, ?string $title = null, ?int $durationMinutes = null): LiveSession
    {
        $session = $cohort->liveSessions()->create([
            'tutor_id' => $cohort->tutor_id,
            'title' => $title ?? __('Weekly live class'),
            'starts_at' => $startsAt,
            'duration_minutes' => $durationMinutes ?? $cohort->session_minutes ?? 60,
            'provider' => config('lisan.live.provider'),
            'status' => LiveSessionStatus::Scheduled,
        ]);

        return $this->provisionRoom($session);
    }

    /**
     * Create one session per week for the full cohort duration (skips weeks already scheduled).
     *
     * @return int number of sessions created
     */
    public function generateWeeklySessions(Cohort $cohort): int
    {
        $cohort->loadMissing('course');
        $weeks = max(1, (int) $cohort->course->duration_weeks);
        [$hour, $minute] = array_map('intval', explode(':', (string) $cohort->weekly_time));

        $first = Carbon::parse($cohort->starts_on, $cohort->timezone)->startOfDay();
        while ($first->dayOfWeek !== (int) $cohort->weekly_day) {
            $first->addDay();
        }
        $first->setTime($hour, $minute);

        $created = 0;
        for ($week = 0; $week < $weeks; $week++) {
            $startsAt = $first->copy()->addWeeks($week)->utc();

            if ($cohort->liveSessions()->where('starts_at', $startsAt)->exists()) {
                continue;
            }

            $this->schedule($cohort, $startsAt, __('Week :n live class', ['n' => $week + 1]));
            $created++;
        }

        return $created;
    }

    public function start(LiveSession $session): LiveSession
    {
        $session->update(['status' => LiveSessionStatus::Live, 'started_at' => now()]);

        return $session;
    }

    public function end(LiveSession $session): LiveSession
    {
        $session->update(['status' => LiveSessionStatus::Ended, 'ended_at' => now()]);

        return $session;
    }

    /** Put an ended class back to live, e.g. when the tutor ended it by mistake. */
    public function reopen(LiveSession $session): LiveSession
    {
        $session->update([
            'status' => LiveSessionStatus::Live,
            'started_at' => $session->started_at ?? now(),
            'ended_at' => null,
        ]);

        return $session;
    }

    /**
     * Record attendance and return the personalised join URL for the user.
     * A child account never gets a link, whatever the caller checked (gap G-1; the file 34 design must be built first).
     *
     * @throws AuthorizationException
     */
    public function joinUrlFor(LiveSession $session, User $user): string
    {
        if ($user->isMinor()) {
            throw new AuthorizationException(__('Live classes are not available for child accounts.'));
        }

        SessionAttendance::firstOrCreate(
            ['live_session_id' => $session->id, 'user_id' => $user->id],
            ['joined_at' => now()],
        );

        $isHost = $user->id === $session->tutor_id || $user->isAdmin();
        $base = $isHost ? ($session->host_url ?? $session->join_url) : $session->join_url;

        if ($session->provider !== 'jitsi') {
            return (string) $base;
        }

        $config = http_build_query([
            'userInfo.displayName' => '"'.$user->name.'"',
            'config.prejoinPageEnabled' => 'false',
            'config.defaultLanguage' => '"'.($user->locale ?? 'en').'"',
        ], '', '&', PHP_QUERY_RFC3986);

        return $base.'#'.$config;
    }

    private function provisionRoom(LiveSession $session): LiveSession
    {
        if ($session->provider === 'jitsi') {
            $room = 'Lisan-'.Str::studly(Str::slug($session->cohort->course->slug ?? 'class')).'-'.$session->id.'-'.Str::lower(Str::random(6));
            $url = 'https://'.config('lisan.live.jitsi_domain').'/'.$room;
            $session->update(['room_name' => $room, 'join_url' => $url, 'host_url' => $url]);
        }

        return $session;
    }
}
