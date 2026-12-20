<?php

namespace App\Http\Middleware;

use App\Services\Features;
use App\Services\KidsHandoverService;
use App\Services\KidsQaidaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kids hand-over lock (websites). A child account that a parent opened on their device stays inside kids mode: the kids
 * pages, the letters, and the lessons of the child's own courses. Any other page sends the child back to the kids home,
 * so only the parent's password ("For grown-ups") leaves kids mode. If kids mode or the hand-over is switched off, the
 * child's session ends instead of opening the rest of the site.
 */
class KeepChildInKidsMode
{
    /** Route names a handed-over child may open. */
    private const ALLOWED = [
        'kids.*',
        'alphabet',
        'locale',
        'learn.show',
        'learn.lesson',
        'learn.complete',
        'learn.position',
        'learn.phrase.complete',
        'learn.listen',
        'learn.game',
        'learn.game.play',
        'learn.quiz',
        'learn.quiz.attempt',
        'learn.exam.start',
        'livewire.*',
        // Signed links to private files: Qaida clips and lesson phrase recordings. The signature still decides access.
        'storage.local',
    ];

    public function __construct(private KidsHandoverService $handover, private Features $features) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $this->handover->isHandedOver($user)) {
            return $next($request);
        }

        if (! $this->features->enabled('kids_mode') || ! $this->features->enabled('kids_handover')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $route = $request->route();
        // Child-only routing: "Log out" behind the Qaida player's grown-ups gate is one of its exits.
        $childOnlyLogout = $request->routeIs('logout') && app(KidsQaidaService::class)->childOnly();
        if ($route === null || $childOnlyLogout || $request->routeIs(...self::ALLOWED) || ($route->getName() === null && $request->is('livewire*', 'up'))) {
            return $next($request);
        }

        return redirect()->route('kids.home');
    }
}
