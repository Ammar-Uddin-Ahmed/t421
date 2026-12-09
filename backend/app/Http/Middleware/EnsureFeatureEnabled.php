<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hides a route (404, as if it did not exist) unless its lisan.features flag is on. Usage: `feature:quran_reader`. */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless((bool) config("lisan.features.{$feature}"), 404);

        return $next($request);
    }
}
