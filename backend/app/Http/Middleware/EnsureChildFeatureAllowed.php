<?php

namespace App\Http\Middleware;

use App\Services\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses a child account (User::isMinor) unless the named server flag allows the feature for children.
 * Usage: `child:chat_for_minors`. Adults pass through untouched. Ground rule 5: a child-facing feature without
 * moderation stays off, so these flags are off by default.
 */
class EnsureChildFeatureAllowed
{
    public function __construct(private Features $features) {}

    public function handle(Request $request, Closure $next, string $flag): Response
    {
        $user = $request->user();

        abort_if($user?->isMinor() && ! $this->features->enabled($flag), 403, __('This feature is not available for child accounts yet.'));

        return $next($request);
    }
}
