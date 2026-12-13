@props(['title' => null, 'track' => null, 'bare' => false])
@php
    $isRtl = in_array(app()->getLocale(), config('lisan.rtl_locales'), true);
    $brand = config('lisan.brand');
    // Kids hand-over: a child on a parent's device sees only the kids header, with no way into the rest of the site.
    $kidsLocked = auth()->check() && app(\App\Services\KidsHandoverService::class)->isHandedOver(auth()->user());
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-app="{{ app(\App\Services\AppProfile::class)->dataApp() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">
    <title>{{ $title ? $title.' · ' : '' }}{{ $isRtl ? $brand['name_ar'] : $brand['name'] }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    {{-- F-090: fonts are self-hosted (public/fonts), so no visitor's IP address is sent to Google. --}}
    <link href="{{ asset('fonts/fonts.css') }}" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
    {{-- F-095: first stop for keyboard users, hidden until it has focus. --}}
    <a href="#main" class="skip-link" data-testid="skip-link">{{ __('Skip to main content') }}</a>
@if ($kidsLocked)
    <x-site.kids-header />
@elseif (! $bare)
    <x-site.header />
@endif

    @if (session('status') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-[1200px] px-4 sm:px-8">
            <div role="{{ session('error') ? 'alert' : 'status' }}" @class(['flex items-start gap-2 rounded-2xl px-4 py-3 text-sm font-medium', 'bg-ok-t text-ok' => session('status') && ! session('error'), 'bg-bad-t text-bad' => session('error')])>
                <x-ui.icon :name="session('error') ? 'info' : 'check'" class="mt-0.5 h-4 w-4" />
                <span>{{ session('error') ?? session('status') }}</span>
            </div>
        </div>
    @endif

    <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

@unless($bare || $kidsLocked)
    <x-site.footer />
@endunless
    @livewireScripts
</body>
</html>
