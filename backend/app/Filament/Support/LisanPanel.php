<?php

namespace App\Filament\Support;

use App\Http\Middleware\EnforceStaffSessionLimits;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Shared Lisan branding, locale handling and middleware for the admin and tutor panels.
 */
class LisanPanel
{
    public static function configure(Panel $panel): Panel
    {
        // Arabic strings for panel-specific labels; the app's own lang/ar.json still takes precedence.
        app('translator')->addJsonPath(app_path('Filament/lang'));

        $panel->login()->profile(isSimple: false);

        // F-100, owner decision D-2: MFA is required for every staff role. The authenticator app (with recovery codes) is
        // the sign-in factor; an emailed code is only a recovery route once the app is set up. The local override
        // LISAN_STAFF_MFA_REQUIRED=false turns MFA off entirely (no code asked, even for staff who set up the app); their
        // saved authenticator setup is kept, so turning it back on needs no new enrolment.
        if ((bool) config('lisan.staff_session.mfa_required')) {
            $panel->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable(), EmailRecoveryAuthentication::make()],
                isRequired: true,
            );
        }

        return $panel
            ->brandName('Lisan')
            ->darkMode(false)
            ->colors([
                // Explicit brand scale: buttons use shade 600, which must be Lisan Teal (#0E5E6F).
                'primary' => [
                    50 => '#eef7f9', 100 => '#dceff2', 200 => '#b6dfe6', 300 => '#82c6d2', 400 => '#3fa3b6',
                    500 => '#1a8a9e', 600 => '#0e5e6f', 700 => '#0c4f5d', 800 => '#0b414d', 900 => '#0b3440', 950 => '#072029',
                ],
                'gray' => Color::Slate,
                'success' => Color::hex('#1E8E4E'),
                'warning' => Color::hex('#C27C0E'),
                'danger' => Color::hex('#C2362F'),
                'info' => Color::hex('#3346A8'),
            ])
            // F-090: self-hosted fonts (public/fonts), no request to Google.
            ->font('Inter', url: fn (): string => asset('fonts/fonts.css'), provider: LocalFontProvider::class)
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(
                    "<style>:root{--font-family:'Inter','IBM Plex Sans Arabic'}html[lang=ar]{--font-family:'IBM Plex Sans Arabic','Inter'}</style>"
                ),
            )
            // One shared design v5 "Riwaq" theme for both panels (resources/css/filament/lisan/theme.css).
            ->viteTheme('resources/css/filament/lisan/theme.css')
            ->brandLogo(fn (): HtmlString => new HtmlString(view('filament.components.brand')->render()))
            ->brandLogoHeight('2.25rem')
            // The signed-in user's name beside the avatar, so staff can see which account they are using.
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => auth()->check()
                    ? '<span data-testid="topbar-user-name" style="align-self:center;margin-inline:.5rem;font-size:.875rem;font-weight:600;white-space:nowrap">'.e(auth()->user()->name).'</span>'
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('filament.components.language-switcher')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => view('filament.components.auth-aside')->render(),
            )
            ->userMenuItems([
                Action::make('switchLanguage')
                    ->label(fn (): string => app()->getLocale() === 'ar' ? 'English' : 'عربي')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn (): string => static::languageUrl(app()->getLocale() === 'ar' ? 'en' : 'ar')),
                // F-043: Urdu (machine-drafted, waiting for a native review).
                Action::make('switchLanguageUrdu')
                    ->label(fn (): string => app()->getLocale() === 'ur' ? 'English' : 'اردو')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn (): string => static::languageUrl(app()->getLocale() === 'ur' ? 'en' : 'ur')),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistent so Livewire update requests (table actions, modals, polling) keep the chosen locale.
            ->persistentMiddleware([SetLocale::class])
            ->authMiddleware([
                Authenticate::class,
                EnforceStaffSessionLimits::class,
            ], isPersistent: true);
    }

    public static function languageUrl(string $locale): string
    {
        return url()->current().'?'.http_build_query(['lang' => $locale]);
    }
}
