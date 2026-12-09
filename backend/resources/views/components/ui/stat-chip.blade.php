@props(['kind' => 'streak', 'value' => 0, 'label' => null])
{{-- V3 stat chip for the header and app bars: streak (flame) or points (gold) with a number. Props: kind streak|points, value, label (accessible name, e.g. "3-day streak"). --}}
@php
    $kinds = ['streak' => ['flame', 'text-flame-x'], 'points' => ['star', 'text-gold-x']];
    [$icon, $text] = $kinds[$kind] ?? $kinds['streak'];
@endphp
<span {{ $attributes->class(['inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-card px-3 text-[14px] font-bold tabular-nums shadow-[0_3px_12px_rgb(38_70_58/0.08)]', $text]) }} @if ($label) role="img" aria-label="{{ $label }}" @endif>
    <x-ui.icon :name="$icon" class="h-[18px] w-[18px]" /><bdi aria-hidden="{{ $label ? 'true' : 'false' }}">{{ $value }}</bdi>
</span>
