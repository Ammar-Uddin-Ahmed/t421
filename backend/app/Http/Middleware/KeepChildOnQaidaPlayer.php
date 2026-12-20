<?php

namespace App\Http\Middleware;

use App\Services\KidsQaidaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Child-only routing (websites, LISAN_QAIDA_CHILD_ONLY). While it is live, a child account, handed over by a parent or
 * signed in directly, sees only the Qaida lesson player: every other page sends it back there. The player's grown-ups
 * gate leads to the only exits: the parent's password page (back to the parent area, or switch child) and log out.
 * With the flag off this does nothing, so routing is exactly as before (KeepChildInKidsMode still applies).
 */
class KeepChildOnQaidaPlayer
{
    /** Route names a child may open while child-only routing is on. */
    private const ALLOWED = [
        'kids.qaida',
        'kids.qaida.*',
        'kids.grown-ups',
        'kids.grown-ups.exit',
        'logout',
        'locale',
        'livewire.*',
        // Signed links to approved Qaida clips. The signature still decides access.
        'storage.local',
    ];

    public function __construct(private KidsQaidaService $qaida) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $user->isMinor() || ! $this->qaida->childOnly()) {
            return $next($request);
        }

        $route = $request->route();
        if ($route === null || $request->routeIs(...self::ALLOWED) || ($route->getName() === null && $request->is('livewire*', 'up'))) {
            return $next($request);
        }

        return redirect()->route('kids.qaida');
    }
}
