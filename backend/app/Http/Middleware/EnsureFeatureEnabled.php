<?php

namespace App\Http\Middleware;

use App\Services\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hides a route (404, as if it did not exist) unless its server flag is on for this app. Usage: `feature:quran_reader`. */
class EnsureFeatureEnabled
{
    public function __construct(private Features $features) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless($this->features->enabled($feature), 404);

        return $next($request);
    }
}
