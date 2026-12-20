<?php

namespace App\Services;

use App\Enums\AgeBand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;

/**
 * Interim age check at learner self sign-up (owner decision D-5; counsel must confirm per market; public launch stays
 * blocked until then).
 *
 * - The sign-up form asks a neutral question ("How old are you?") with no hint of the cut-off.
 * - Only the derived age band is stored on the profile, never the age or a date.
 * - An answer under the cut-off creates no account; the learner is sent to the parent route, and the answer cannot be
 *   changed straight away: the device (cookie) and network address (hashed, in the cache) are locked for a while.
 */
class AgeGate
{
    public const COOKIE = 'lisan_age_gate';

    public function minimumAge(): int
    {
        return (int) config('lisan.age_gate.self_signup_min_age');
    }

    public function isLocked(Request $request): bool
    {
        return $request->cookies->get(self::COOKIE) === 'parent' || Cache::has($this->cacheKey($request));
    }

    /** Returns the band to store, or null when the learner must go through a parent (and locks the answer). */
    public function bandFor(int $age, Request $request): ?AgeBand
    {
        if ($this->isLocked($request) || $age < $this->minimumAge()) {
            $this->lock($request);

            return null;
        }

        return AgeBand::fromAge($age);
    }

    private function lock(Request $request): void
    {
        $minutes = (int) config('lisan.age_gate.lock_hours') * 60;
        Cache::put($this->cacheKey($request), true, now()->addMinutes($minutes));
        Cookie::queue(self::COOKIE, 'parent', $minutes);
    }

    private function cacheKey(Request $request): string
    {
        return 'age-gate:'.hash('sha256', (string) $request->ip().'|'.config('app.key'));
    }
}
