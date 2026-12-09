<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shorter sessions for the admin and tutor panels than for parents and learners (owner decision 9 Dec 2026):
 * signed out after config('lisan.staff_session.idle_minutes') without activity, or
 * config('lisan.staff_session.absolute_hours') after signing in, whichever comes first.
 * A "remember me" cookie does not bring a staff session back: the panel needs a fresh password sign-in.
 */
class EnforceStaffSessionLimits
{
    public const LOGIN_AT = 'staff_session.login_at';

    public const LAST_SEEN = 'staff_session.last_seen';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->getTimestamp();

        if (! $session->has(self::LOGIN_AT)) {
            if (Auth::viaRemember()) {
                return $this->signOut($request);
            }
            $session->put([self::LOGIN_AT => $now, self::LAST_SEEN => $now]);

            return $next($request);
        }

        $idle = (int) config('lisan.staff_session.idle_minutes') * 60;
        $absolute = (int) config('lisan.staff_session.absolute_hours') * 3600;

        if ($now - (int) $session->get(self::LAST_SEEN) > $idle || $now - (int) $session->get(self::LOGIN_AT) > $absolute) {
            return $this->signOut($request);
        }

        $session->put(self::LAST_SEEN, $now);

        return $next($request);
    }

    private function signOut(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->guest(Filament::getLoginUrl() ?? route('login'));
    }
}
