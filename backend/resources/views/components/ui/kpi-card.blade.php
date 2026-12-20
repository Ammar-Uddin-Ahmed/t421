@props(['label', 'value', 'note' => null, 'delta' => null, 'deltaTone' => 'neutral'])
{{-- Lisan v2 KPI card (teacher / embassy portals, flat: no press base). Props: label (uppercase caption), value (32px tabular number), note (small line),
     delta (text such as "+12%"), deltaTone ok|bad|neutral (the sign in the text carries the meaning, the colour only reinforces it). --}}
@php
    $deltaTones = ['ok' => 'bg-ok-t text-ok', 'bad' => 'bg-bad-t text-bad', 'neutral' => 'bg-sunk text-ink2'];
@endphp
<div {{ $attributes->class('rounded-[20px] border border-line bg-card p-5') }}>
    <div class="text-[12px] font-semibold uppercase leading-snug tracking-[0.06em] text-ink2">{{ $label }}</div>
    <div class="mt-2 text-[32px] font-semibold leading-[1.1] tracking-[-0.02em] tabular-nums">{{ $value }}</div>
    @if ($note || $delta)
        <div class="mt-2 flex flex-wrap items-center gap-2 text-[13.5px] text-ink2">
            @if ($delta)<span dir="ltr" class="inline-flex min-h-[24px] items-center rounded-full px-2 text-[12.5px] font-semibold tabular-nums {{ $deltaTones[$deltaTone] ?? $deltaTones['neutral'] }}">{{ $delta }}</span>@endif
            @if ($note)<span>{{ $note }}</span>@endif
        </div>
    @endif
</div>
