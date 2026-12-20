<?php

namespace App\Http\Middleware;

use App\Services\KidsHandoverService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A child account that a parent manages works only while the parent's consent is active. When consent is withdrawn
 * (or the policy version changes), the child's next request ends its session: API tokens are revoked, web sessions end.
 */
class EnsureGuardianConsent
{
    public function __construct(private KidsHandoverService $handover) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?? $request->user('sanctum');
        if ($user === null || ! $user->isMinor() || $this->handover->consentAllows($user)) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            $user->tokens()->delete();

            return response()->json(['message' => __('A parent needs to give consent again.')], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => __('A parent needs to give consent again.')]);
    }
}
