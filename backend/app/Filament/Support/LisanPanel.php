<?php

namespace App\Filament\Support;

use App\Filament\Pages\Dashboard;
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
use Filament\Support\Enums\Width;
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
 * Shared Lisan branding, locale handling and middleware for the admin, tutor and scholar panels.
 */
class LisanPanel
{
    /**
     * Primary colour scale per panel (design v5 "Riwaq"): admin is the shared Lisan green, the tutor portal the Lisan Pro
     * teal and the scholar portal the Lisan Quran emerald. Shade 600 is the brand token itself (links, focus, selected).
     *
     * @var array<string, array<int, string>>
     */
    public const PALETTES = [
        'admin' => [
            50 => '#eef6f2', 100 => '#e3f0eb', 200 => '#cde3da', 300 => '#8fb5a6', 400 => '#5fa588',
            500 => '#2f806a', 600 => '#0b5d4b', 700 => '#084e3f', 800 => '#074638', 900 => '#063f33', 950 => '#042b23',
        ],
        'tutor' => [
            50 => '#eef3f1', 100 => '#e3eae7', 200 => '#c9d6d1', 300 => '#9fb5ad', 400 => '#6f8d83',
            500 => '#4f7166', 600 => '#3a5a50', 700 => '#314d44', 800 => '#294039', 900 => '#21352f', 950 => '#152320',
        ],
        'scholar' => [
            50 => '#ebf6f0', 100 => '#e1f0e8', 200 => '#bfe0cf', 300 => '#88c4a5', 400 => '#4da37c',
            500 => '#2a8a64', 600 => '#187a56', 700 => '#136547', 800 => '#0f5a44', 900 => '#0d4a38', 950 => '#08382b',
        ],
    ];

    /** @param  'admin'|'tutor'|'scholar'  $palette */
    public static function configure(Panel $panel, string $palette = 'admin'): Panel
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
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors([
                'primary' => self::PALETTES[$palette],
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
            // One shared design v5 "Riwaq" theme for all three panels (resources/css/filament/lisan/theme.css).
            ->viteTheme('resources/css/filament/lisan/theme.css')
            ->brandLogo(fn (): HtmlString => new HtmlString(view('filament.components.brand')->render()))
            ->brandLogoHeight('2.5rem')
            // Full width, so the page band can run edge to edge.
            ->maxContentWidth(Width::Full)
            // The signed-in user's name beside the avatar, so staff can see which account they are using.
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => auth()->check()
                    ? '<span class="lisan-user-name" data-testid="topbar-user-name" style="align-self:center;margin-inline:.5rem;font-size:.875rem;font-weight:600;white-space:nowrap">'.e(auth()->user()->name).'</span>'
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE,
                fn (): HtmlString => new HtmlString('<p class="lisan-eyebrow">'.e(__('Dashboard')).'</p>'),
                scopes: Dashboard::class,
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
            ->sidebarWidth('17rem')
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

    /** "Admin console", "Tutor portal" or "Scholar portal", in the current language. */
    public static function portalName(): string
    {
        return match (filament()->getId()) {
            'tutor' => __('Tutor portal'),
            'scholar' => __('Scholar portal'),
            default => __('Admin console'),
        };
    }

    /** Page heading in the brand's two tones: the statement in ink (or white), the payoff in gold. */
    public static function twoTone(string $statement, string $payoff): HtmlString
    {
        return new HtmlString(e($statement).' <span class="lisan-hl">'.e($payoff).'</span>');
    }

    public static function languageUrl(string $locale): string
    {
        return url()->current().'?'.http_build_query(['lang' => $locale]);
    }
}
