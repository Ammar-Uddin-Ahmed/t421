@props(['icon', 'tone' => 'teal', 'size' => 40])
{{-- Lisan v2 icon tile (40px, radius 12). Props: icon (x-ui.icon name), tone teal|gold|flame|em|ind|dim, size (px). Decorative. --}}
@php
    $tones = ['teal' => 'bg-teal-t text-teal-x', 'gold' => 'bg-gold-t text-gold-x', 'flame' => 'bg-flame-t text-flame-x', 'em' => 'bg-em-t text-em-x', 'ind' => 'bg-ind-t text-ind-x', 'dim' => 'bg-sunk text-ink2'];
@endphp
<span {{ $attributes->class(['raise-tile inline-flex flex-none items-center justify-center rounded-xl', $tones[$tone] ?? $tones['teal']]) }} style="width: {{ $size }}px; height: {{ $size }}px">
    <x-ui.icon :name="$icon" class="h-5 w-5" />
</span>
