@props(['session', 'timezone' => null])
{{-- V3 next-live-class card (green). Props: session (LiveSession with cohort.course.track and tutor loaded), timezone. Shows the join button only when the
     session is joinable, otherwise the same "Join opens 10 minutes before the start" notice as before. --}}
@php
    $when = $session->starts_at->timezone($timezone ?? config('app.timezone'))->locale(app()->getLocale())->translatedFormat('l j M · H:i');
@endphp
<x-ui.hero-panel tone="live" :attributes="$attributes->class('p-6 shadow-[0_10px_24px_rgb(15_90_63/0.28)]')">
    <x-ui.skyline />
    <div class="flex flex-wrap items-center gap-5">
        <span class="grid h-14 w-14 flex-none place-items-center rounded-[18px] bg-white/20"><x-ui.icon name="video" class="h-7 w-7" /></span>
        <div class="min-w-0 flex-1">
            @if ($session->isLiveNow())
                <p class="flex items-center gap-2 text-[13px] font-semibold"><span class="h-2 w-2 rounded-full bg-gold motion-safe:animate-pulse"></span>{{ __('Live now') }}</p>
            @else
                <p class="text-[13px] font-medium text-white/90">{{ __('Next live class') }} · {{ $session->starts_at->locale(app()->getLocale())->diffForHumans() }}</p>
            @endif
            <h2 class="mt-0.5 text-[21px] font-semibold leading-tight">{{ $session->title }}</h2>
            <p class="mt-1 text-[14px] text-white/90">{{ $when }} · {{ $session->cohort->course->tr('title') }}@if ($session->tutor) · {{ __('with :name', ['name' => $session->tutor->name]) }}@endif</p>
        </div>
        @if ($session->isJoinable())
            <x-ui.button variant="gold" size="lg" press icon="video" :href="route('live.join', $session)" target="_blank">{{ __('Join class') }}</x-ui.button>
        @else
            <p class="max-w-[220px] rounded-xl bg-white/15 px-4 py-3 text-center text-[13.5px] leading-snug">{{ __('Join opens 10 minutes before the start') }}</p>
        @endif
    </div>
</x-ui.hero-panel>
