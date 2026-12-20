@props(['tone' => 'teal', 'gradient' => false])
{{-- Lisan hero panel (radius 28, star pattern behind the content). Props: tone teal|em|ink, gradient (V3: teal 160deg gradient, hero shadow, lattice at 7%; teal tone only).
     Text is white in both themes; ink uses the fixed dark surface. --}}
@php
    $tones = ['teal' => 'bg-teal', 'em' => 'bg-em', 'ink' => 'bg-ink-surface', 'live' => 'bg-live'];
@endphp
<div {{ $attributes->class(['relative overflow-hidden rounded-[28px] text-white [&>*:not(.star-pattern):not(.skyline)]:relative', $tones[$tone] ?? $tones['teal'], 'hero-gradient' => $gradient && $tone === 'teal']) }}>
    <x-star-pattern />
    {{ $slot }}
</div>
