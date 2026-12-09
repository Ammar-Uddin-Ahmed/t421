<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hard rule, not a flag: child accounts (User::isMinor) are always refused. Every AI route (AI tutor, AI conversation,
 * AI explanations: F-060, F-037) must use `adult` together with its feature flag. Opening AI to children needs a code
 * change, made only after the F-093 moderation tests pass and the owner approves (docs/research/43).
 */
class EnsureAdultAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isMinor(), 403, __('This feature is not available for child accounts.'));

        return $next($request);
    }
}
