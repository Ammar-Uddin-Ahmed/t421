@props(['title' => null, 'track' => null, 'bare' => false])
@php
    $isRtl = in_array(app()->getLocale(), config('lisan.rtl_locales'), true);
    $brand = config('lisan.brand');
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
    {{-- F-095: the first thing a keyboard reaches on every page. --}}
    <a href="#main" class="sr-only z-[100] rounded-full bg-ink px-5 py-3 text-[15px] font-semibold text-white focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:outline-none focus:ring-2 focus:ring-gold" data-skip-link>{{ __('Skip to main content') }}</a>
@unless($bare)
    <x-site.header />
@endunless

    @if (session('status') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-[1200px] px-4 sm:px-8">
            <div role="{{ session('error') ? 'alert' : 'status' }}" @class(['flex items-start gap-2 rounded-2xl px-4 py-3 text-sm font-medium', 'bg-ok-t text-ok' => session('status') && ! session('error'), 'bg-bad-t text-bad' => session('error')])>
                <x-ui.icon :name="session('error') ? 'info' : 'check'" class="mt-0.5 h-4 w-4" />
                <span>{{ session('error') ?? session('status') }}</span>
            </div>
        </div>
    @endif

    @if (\App\Support\Locales::isDraft(app()->getLocale()))
        {{-- F-043: machine-drafted strings nobody has checked yet. --}}
        <p class="bg-gold/15 px-4 py-2 text-center text-[14px] text-ink" role="note" data-draft-language>
            <span class="me-1 rounded bg-gold px-1.5 py-0.5 text-[12px] font-bold text-ink" lang="en" dir="ltr">DRAFT</span>
            {{ __('This translation is a machine draft that has not been checked yet. Some text is still in English.') }}
        </p>
    @endif
    <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

@unless($bare)
    <x-site.footer />
@endunless
    @livewireScripts
</body>
</html>
