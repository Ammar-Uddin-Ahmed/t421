<?php

namespace App\Filament\Support;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Owner decision D-2: the authenticator app is the staff sign-in factor; an emailed code is only a recovery route.
 * So email codes count (and can be set up) only once the authenticator app is set up: email alone never satisfies the
 * "MFA required" rule, and on the sign-in screen the app comes first with email offered as the alternative.
 */
class EmailRecoveryAuthentication extends EmailAuthentication
{
    public function isEnabled(Authenticatable $user): bool
    {
        return $this->hasAppAuthentication($user) && parent::isEnabled($user);
    }

    public function getManagementSchemaComponents(): array
    {
        return $this->hasAppAuthentication(Filament::auth()->user()) ? parent::getManagementSchemaComponents() : [];
    }

    private function hasAppAuthentication(?Authenticatable $user): bool
    {
        return $user instanceof HasAppAuthentication && filled($user->getAppAuthenticationSecret());
    }
}
