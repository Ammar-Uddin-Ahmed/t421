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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Readex+Pro:wght@400;500;600;700&family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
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

    <main class="flex-1">
        {{ $slot }}
    </main>

@unless($bare)
    <x-site.footer />
@endunless
    @livewireScripts
</body>
</html>
