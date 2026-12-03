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
    <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600;700&family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
@unless($bare)
    <header class="sticky top-0 z-40 border-b border-sand-200 bg-surface/90 backdrop-blur" x-data="{ open: false }">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-logo-mark class="h-9 w-9" />
                <span class="flex items-baseline gap-2">
                    <span class="text-lg font-extrabold tracking-tight text-ink">Lisan</span>
                    <span class="font-arabic text-base font-semibold text-link">لسان</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 md:flex">
                <a href="{{ route('tracks.show', 'professionals') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-pro-50 hover:text-pro-ink {{ request()->is('tracks/professionals') ? 'text-pro-ink' : '' }}">{{ __('Lisan Pro') }}</a>
                <a href="{{ route('tracks.show', 'quran') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-quran-50 hover:text-quran-ink {{ request()->is('tracks/quran') ? 'text-quran-ink' : '' }}">{{ __('Lisan Quran') }}</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-sand-100 {{ request()->routeIs('dashboard', 'learn.*') ? 'text-link' : '' }}">{{ __('My learning') }}</a>
                    <a href="{{ route('leaderboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-sand-100 {{ request()->routeIs('leaderboard') ? 'text-link' : '' }}">{{ __('Leaderboard') }}</a>
                    <a href="{{ route('chat') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-sand-100 {{ request()->routeIs('chat') ? 'text-link' : '' }}">{{ __('Messages') }}</a>
                @endauth
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('locale', $isRtl ? 'en' : 'ar') }}" class="btn btn-ghost min-h-9 px-3 text-sm" title="{{ __('Switch language') }}">
                    <x-lisan-icon name="globe" class="h-4 w-4" />
                    <span class="{{ $isRtl ? '' : 'font-arabic' }}">{{ $isRtl ? 'English' : 'عربي' }}</span>
                </a>
                <button type="button" x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                        @click="dark = ! dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; try { localStorage.setItem('lisan-theme', dark ? 'dark' : 'light'); } catch (e) {}"
                        class="btn btn-ghost min-h-9 px-2" x-bind:aria-label="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'" x-bind:title="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'">
                    <x-lisan-icon name="moon" class="h-5 w-5" x-show="! dark" />
                    <x-lisan-icon name="sun" class="h-5 w-5" x-cloak x-show="dark" />
                </button>
                @auth
                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false">
                        <button @click="menu = !menu" class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-700 text-sm font-semibold text-white">{{ auth()->user()->initials() }}</button>
                        <div x-cloak x-show="menu" x-transition class="absolute end-0 mt-2 w-56 rounded-card border border-sand-200 bg-surface p-1.5 shadow-lg">
                            <div class="px-3 py-2">
                                <p class="text-sm font-semibold">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-sand-100">{{ __('My learning') }}</a>
                            <a href="{{ route('account') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-sand-100">{{ __('Account & invoices') }}</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="block w-full rounded-lg px-3 py-2 text-start text-sm text-danger hover:bg-sand-100">{{ __('Log out') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost hidden min-h-9 sm:inline-flex">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary min-h-9">{{ __('Get started') }}</a>
                @endauth
                <button class="md:hidden btn btn-ghost min-h-9 px-2" @click="open = !open" aria-label="Menu"><x-lisan-icon name="menu" class="h-5 w-5" /></button>
            </div>
        </div>
        <div x-cloak x-show="open" class="border-t border-sand-200 bg-surface px-4 py-3 md:hidden">
            <a href="{{ route('tracks.show', 'professionals') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Lisan Pro') }}</a>
            <a href="{{ route('tracks.show', 'quran') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Lisan Quran') }}</a>
            @auth
                <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('My learning') }}</a>
                <a href="{{ route('leaderboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Leaderboard') }}</a>
                <a href="{{ route('chat') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Messages') }}</a>
                <a href="{{ route('account') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Account & invoices') }}</a>
            @else
                <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2 text-sm font-medium">{{ __('Log in') }}</a>
            @endauth
        </div>
    </header>
@endunless

    @if (session('status') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6">
            <div @class(['rounded-lg px-4 py-3 text-sm font-medium', 'bg-quran-50 text-quran-ink border border-quran-100' => session('status'), 'bg-danger/10 text-danger border border-danger/20' => session('error')])>
                {{ session('status') ?? session('error') }}
            </div>
        </div>
    @endif

    <main class="flex-1">
        {{ $slot }}
    </main>

@unless($bare)
    <footer class="mt-16 border-t border-sand-200 bg-surface">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="flex items-center gap-2.5"><x-logo-mark class="h-8 w-8" /><span class="font-extrabold text-ink">Lisan · لسان</span></div>
                <p class="mt-3 max-w-sm text-sm text-muted">{{ __('Arabic for professionals and for understanding the Quran — weekly live classes with your own tutor.') }}</p>
                <div class="mt-4 flex items-center gap-2 text-xs text-muted">
                    <span class="pill bg-sand-100 text-ink">mada</span><span class="pill bg-sand-100 text-ink">VISA</span><span class="pill bg-sand-100 text-ink">Mastercard</span><span class="pill bg-sand-100 text-ink">Apple Pay</span>
                </div>
            </div>
            <div>
                <p class="text-sm font-semibold">{{ __('Tracks') }}</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('tracks.show', 'professionals') }}" class="hover:text-pro-600">{{ __('Lisan Pro') }}</a></li>
                    <li><a href="{{ route('tracks.show', 'quran') }}" class="hover:text-quran-600">{{ __('Lisan Quran') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">{{ __('Company') }}</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li>{{ config('lisan.seller.name') }}</li>
                    <li>{{ __('VAT no.') }} {{ config('lisan.seller.vat_number') }}</li>
                    <li>{{ config('lisan.brand.support_email') }}</li>
                </ul>
            </div>
        </div>
    </footer>
@endunless
    @livewireScripts
</body>
</html>
