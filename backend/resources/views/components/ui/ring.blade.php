@props(['value' => 0, 'max' => 100, 'size' => 52, 'stroke' => 6, 'tone' => 'teal', 'label' => null])
{{-- Lisan v2 progress ring (SVG, stroke-dasharray). It starts at the top and fills clockwise, and counter-clockwise in RTL (mirrored). Props: value, max, size (px, default 52), stroke (px), tone teal|gold|em|flame|ind, label (accessible name).
     The slot is the centre content (e.g. "2/3"). --}}
@php
    $strokes = ['teal' => 'stroke-teal', 'gold' => 'stroke-gold', 'em' => 'stroke-em', 'flame' => 'stroke-flame', 'ind' => 'stroke-ind'];
    $radius = ($size - $stroke) / 2;
    $circumference = 2 * M_PI * $radius;
    $percent = $max > 0 ? max(0, min(1, $value / $max)) : 0;
@endphp
<div role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}" @if ($label) aria-label="{{ $label }}" @endif
     {{ $attributes->class('relative inline-flex flex-none items-center justify-center') }} style="width: {{ $size }}px; height: {{ $size }}px">
    <svg viewBox="0 0 {{ $size }} {{ $size }}" width="{{ $size }}" height="{{ $size }}" class="absolute inset-0 -rotate-90 rtl:-scale-x-100" fill="none" aria-hidden="true">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" class="stroke-track" stroke-width="{{ $stroke }}" />
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" class="{{ $strokes[$tone] ?? $strokes['teal'] }}" stroke-width="{{ $stroke }}" stroke-linecap="round"
                stroke-dasharray="{{ round($circumference, 2) }}" stroke-dashoffset="{{ round($circumference * (1 - $percent), 2) }}" />
    </svg>
    <span class="relative text-[13px] font-semibold tabular-nums leading-none">{{ $slot }}</span>
</div>
