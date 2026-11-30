<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale resolution order: ?lang= → session → authenticated user → Accept-Language → default (en).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('lisan.locales');
        $locale = null;

        if (in_array($request->query('lang'), $supported, true)) {
            $locale = $request->query('lang');
            if ($request->hasSession()) {
                $request->session()->put('locale', $locale);
            }
        }

        if ($request->is('api/*')) {
            // Mobile clients send the UI language explicitly; it wins over the saved profile language.
            $header = $request->header('Accept-Language');
            $locale ??= $header ? $request->getPreferredLanguage($supported) : null;
        }

        $locale ??= $request->hasSession() ? $request->session()->get('locale') : null;
        $locale ??= $request->user()?->locale;
        $locale ??= $request->getPreferredLanguage($supported);

        app()->setLocale(in_array($locale, $supported, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
