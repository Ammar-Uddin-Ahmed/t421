@props(['tone' => 'teal'])
{{-- Lisan v2 hero panel (radius 28, star pattern behind the content). Props: tone teal|em|ink. Text is white in both themes; ink uses the fixed dark surface. --}}
@php
    $tones = ['teal' => 'bg-teal', 'em' => 'bg-em', 'ink' => 'bg-ink-surface'];
@endphp
<div {{ $attributes->class(['relative overflow-hidden rounded-[28px] text-white [&>*:not(.star-pattern)]:relative', $tones[$tone] ?? $tones['teal']]) }}>
    <x-star-pattern />
    {{ $slot }}
</div>
