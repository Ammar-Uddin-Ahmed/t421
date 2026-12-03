@props(['value' => 0, 'max' => 100, 'tone' => 'teal', 'label' => null])
{{-- Lisan v2 meter: 8px progress bar. Props: value, max, tone teal|gold|em|flame|ind|dark (dark = gold fill on a hero panel), label (accessible name). Fills from the inline-start edge. --}}
@php
    $fills = ['teal' => 'bg-teal', 'gold' => 'bg-gold', 'em' => 'bg-em', 'flame' => 'bg-flame', 'ind' => 'bg-ind', 'dark' => 'bg-gold'];
    $percent = $max > 0 ? max(0, min(100, $value / $max * 100)) : 0;
@endphp
<div role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}" @if ($label) aria-label="{{ $label }}" @endif
     {{ $attributes->class(['h-2 overflow-hidden rounded-full', $tone === 'dark' ? 'bg-white/20' : 'bg-track']) }}>
    <i class="block h-full rounded-full {{ $fills[$tone] ?? $fills['teal'] }}" style="width: {{ round($percent, 2) }}%"></i>
</div>
