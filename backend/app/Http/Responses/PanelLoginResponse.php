<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * After a panel login, only honour the "intended" URL when it belongs to the panel the user
 * signed in to. Otherwise a stale intended URL (e.g. /admin from an earlier visit) would send
 * a tutor who signed in at /tutor/login to a panel they cannot open.
 */
class PanelLoginResponse implements LoginResponse
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $panelUrl = Filament::getUrl();
        $intended = session()->pull('url.intended');

        if (is_string($intended) && ($intended === $panelUrl || Str::startsWith($intended, rtrim($panelUrl, '/').'/'))) {
            return redirect()->to($intended);
        }

        return redirect()->to($panelUrl);
    }
}
