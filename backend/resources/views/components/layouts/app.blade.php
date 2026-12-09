@props(['title' => null, 'track' => null, 'bare' => false])
@php
    $isRtl = in_array(app()->getLocale(), config('lisan.rtl_locales'), true);
    $brand = config('lisan.brand');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    {{-- Apply the stored (or system) theme before first paint so there is no light flash in dark mode. --}}
    <script>
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('lisan-theme'); } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <title>{{ $title ? $title.' · ' : '' }}{{ $isRtl ? $brand['name_ar'] : $brand['name'] }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Readex+Pro:wght@400;500;600;700&family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
@unless($bare)
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $navLinks = [
            ['label' => __('Lisan Pro'), 'href' => route('tracks.show', 'professionals'), 'active' => request()->is('tracks/professionals')],
            ['label' => __('Lisan Quran'), 'href' => route('tracks.show', 'quran'), 'active' => request()->is('tracks/quran')],
        ];
        if (auth()->check()) {
            $navLinks[] = ['label' => __('My learning'), 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard', 'learn.*')];
            $navLinks[] = ['label' => __('Leaderboard'), 'href' => route('leaderboard'), 'active' => request()->routeIs('leaderboard')];
            $navLinks[] = ['label' => __('Messages'), 'href' => route('chat'), 'active' => request()->routeIs('chat')];
        }
    @endphp
    <header class="sticky top-0 z-40 bg-ink-surface text-white" x-data="{ open: false }">
        <div class="mx-auto flex min-h-[76px] max-w-[1200px] flex-wrap items-center gap-x-7 gap-y-2 px-4 sm:px-8">
            <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center gap-2.5 text-[21px] font-semibold tracking-[-0.02em] text-white no-underline {{ $focus }}">
                <x-logo-star class="h-[38px] w-[38px]" />
                <span>Lisan</span><span lang="ar" class="font-arabic text-base font-semibold text-gold">لسان</span>
            </a>

            <nav aria-label="{{ __('Main') }}" class="hidden flex-wrap gap-x-6 md:flex">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                       class="relative inline-flex min-h-[44px] items-center text-[15px] no-underline {{ $focus }} {{ $link['active'] ? 'font-semibold text-gold' : 'font-medium text-white' }}">{{ $link['label'] }}@if ($link['active'])<span aria-hidden="true" class="absolute inset-x-0 bottom-1.5 h-0.5 rounded-sm bg-gold"></span>@endif</a>
                @endforeach
            </nav>

            <div class="ms-auto flex items-center gap-2">
                @auth
                    @if (! auth()->user()->isAdmin() && ! auth()->user()->isTutor())
                        @php($headerStats = app(\App\Services\GamificationService::class)->summary(auth()->user()))
                        <a href="{{ route('leaderboard') }}" class="hidden items-center gap-2 no-underline sm:flex {{ $focus }} rounded-full" aria-label="{{ __(':count-day streak', ['count' => $headerStats['current_streak']]) }}, {{ __(':count points', ['count' => number_format($headerStats['points'])]) }}">
                            <x-ui.stat-chip kind="streak" :value="$headerStats['current_streak']" />
                            <x-ui.stat-chip kind="points" :value="number_format($headerStats['points'])" />
                        </a>
                    @endif
                @endauth
                <a href="{{ route('locale', $isRtl ? 'en' : 'ar') }}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl px-2 text-[15px] font-medium text-white no-underline {{ $focus }}" title="{{ __('Switch language') }}" hreflang="{{ $isRtl ? 'en' : 'ar' }}">
                    <x-ui.icon name="language" class="h-5 w-5" />
                    <span lang="{{ $isRtl ? 'en' : 'ar' }}">{{ $isRtl ? 'English' : 'العربية' }}</span>
                </a>
                <button type="button" x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                        @click="dark = ! dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; try { localStorage.setItem('lisan-theme', dark ? 'dark' : 'light'); } catch (e) {}"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-white {{ $focus }}" x-bind:aria-label="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'" x-bind:title="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'">
                    <x-ui.icon name="moon" class="h-5 w-5" x-show="! dark" />
                    <x-ui.icon name="sun" class="h-5 w-5" x-cloak x-show="dark" />
                </button>
                @auth
                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                        <button type="button" @click="menu = !menu" x-bind:aria-expanded="menu" aria-haspopup="true" aria-label="{{ auth()->user()->name }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full {{ $focus }}">
                            <x-ui.avatar :initials="auth()->user()->initials()" />
                        </button>
                        <div x-cloak x-show="menu" x-transition class="absolute end-0 mt-2 w-60 rounded-[20px] border border-line bg-card p-1.5 text-ink shadow-lg">
                            <div class="px-3 py-2">
                                <p class="text-sm font-semibold">{{ auth()->user()->name }}</p>
                                <p class="truncate text-[13px] text-ink2" dir="ltr">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('dashboard') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('My learning') }}</a>
                            <a href="{{ route('account') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('Account & invoices') }}</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="flex min-h-[44px] w-full items-center rounded-xl px-3 text-start text-sm font-medium text-bad hover:bg-sunk {{ $focus }}">{{ __('Log out') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <x-ui.button variant="quiet" size="sm" :href="route('login')" class="!hidden sm:!inline-flex">{{ __('Log in') }}</x-ui.button>
                    <x-ui.button size="sm" :href="route('register')">{{ __('Get started') }}</x-ui.button>
                @endauth
                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-white md:hidden {{ $focus }}" @click="open = !open" x-bind:aria-expanded="open" aria-controls="mobile-menu" aria-label="{{ __('Menu') }}"><x-ui.icon name="menu" class="h-6 w-6" /></button>
            </div>
        </div>
        <nav id="mobile-menu" x-cloak x-show="open" aria-label="{{ __('Main') }}" class="border-t border-line bg-paper px-4 py-2 md:hidden">
            @foreach ($navLinks as $link)
                <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif class="flex min-h-[44px] items-center rounded-xl px-3 text-[15px] no-underline {{ $focus }} {{ $link['active'] ? 'font-semibold text-teal-x' : 'font-medium text-ink' }}">{{ $link['label'] }}</a>
            @endforeach
            @auth
                <a href="{{ route('account') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-[15px] font-medium text-ink no-underline {{ $focus }}">{{ __('Account & invoices') }}</a>
            @else
                <a href="{{ route('login') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-[15px] font-medium text-ink no-underline {{ $focus }}">{{ __('Log in') }}</a>
            @endauth
        </nav>
    </header>
@endunless

    @if (session('status') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-[1200px] px-4 sm:px-8">
            <div role="{{ session('error') ? 'alert' : 'status' }}" @class(['flex items-start gap-2 rounded-2xl px-4 py-3 text-sm font-medium', 'bg-ok-t text-ok' => session('status') && ! session('error'), 'bg-bad-t text-bad' => session('error')])>
                <x-ui.icon :name="session('error') ? 'info' : 'check'" class="mt-0.5 h-4 w-4" />
                <span>{{ session('error') ?? session('status') }}</span>
            </div>
        </div>
    @endif

    <main class="flex-1">
        {{ $slot }}
    </main>

@unless($bare)
    <footer class="mt-16 border-t border-line">
        <div class="mx-auto grid max-w-[1200px] gap-8 px-4 py-10 sm:px-8 md:grid-cols-4">
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center gap-2.5 text-lg font-semibold tracking-[-0.02em] text-ink no-underline"><x-logo-star class="h-[30px] w-[30px]" />Lisan <span lang="ar" class="font-arabic text-base text-teal-x">لسان</span></a>
                <p class="mt-2 max-w-sm text-[13.5px] leading-snug text-ink2">{{ __('Arabic for professionals and for understanding the Quran — weekly live classes with your own tutor.') }}</p>
                <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="{{ __('Payment methods') }}">
                    @foreach (['mada', 'VISA', 'Mastercard', 'Apple Pay'] as $method)<li><x-ui.chip tone="glass" dir="ltr">{{ $method }}</x-ui.chip></li>@endforeach
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">{{ __('Tracks') }}</p>
                <ul class="mt-2 text-[13.5px]">
                    <li><a href="{{ route('tracks.show', 'professionals') }}" class="inline-flex min-h-[44px] items-center text-ink2 no-underline hover:text-ink">{{ __('Lisan Pro') }}</a></li>
                    <li><a href="{{ route('tracks.show', 'quran') }}" class="inline-flex min-h-[44px] items-center text-ink2 no-underline hover:text-ink">{{ __('Lisan Quran') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">{{ __('Company') }}</p>
                <ul class="mt-3 space-y-2 text-[13.5px] text-ink2">
                    <li>{{ config('lisan.seller.name') }}</li>
                    <li>{{ __('VAT no.') }} <bdi>{{ config('lisan.seller.vat_number') }}</bdi></li>
                    <li><bdi>{{ config('lisan.brand.support_email') }}</bdi></li>
                    <li><a href="{{ route('credits') }}" class="inline-flex min-h-[44px] items-center text-ink2 no-underline hover:text-ink">{{ __('About and credits') }}</a></li>
                </ul>
            </div>
        </div>
    </footer>
@endunless
    @livewireScripts
</body>
</html>
