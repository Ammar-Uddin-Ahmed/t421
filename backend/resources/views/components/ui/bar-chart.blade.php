@props(['items', 'label', 'unit' => '', 'height' => 160, 'tone' => 'teal'])
{{-- Lisan v2 bar chart, pure HTML/CSS. Props: items = [['label' => 'Mon', 'value' => 12]], label (accessible summary name), unit (suffix on the value labels, e.g. "%"),
     height (plot height px), tone teal|gold|em|ind. Every bar carries its value label; the axis ticks come from the same scale (0 to a rounded maximum, 4 steps).
     The y axis sits on the inline-start side and mirrors in RTL. --}}
@php
    $fills = ['teal' => 'bg-teal', 'gold' => 'bg-gold', 'em' => 'bg-em', 'ind' => 'bg-ind'];
    $highest = max(array_merge([1], array_map(fn ($item) => $item['value'], $items)));
    $rawStep = $highest / 4;
    $magnitude = 10 ** floor(log10($rawStep));
    $step = $magnitude;
    foreach ([1, 2, 2.5, 5, 10] as $multiplier) {
        $step = $multiplier * $magnitude;
        if ($step >= $rawStep) {
            break;
        }
    }
    $axisMax = $step * 4;
    $ticks = [0, 1, 2, 3, 4];
@endphp
<figure {{ $attributes->class('m-0') }} role="group" aria-label="{{ $label }}">
    <div class="flex gap-2">
        <div class="relative flex-none text-[12px] tabular-nums text-ink2" style="height: {{ $height }}px; width: {{ strlen((string) ($axisMax.$unit)) * 7 + 4 }}px" aria-hidden="true">
            @foreach ($ticks as $tick)
                <span class="absolute end-0 -translate-y-1/2 leading-none" style="bottom: {{ $tick * 25 }}%;">{{ $tick * $step }}{{ $unit }}</span>
            @endforeach
        </div>
        <div class="relative min-w-0 flex-1">
            <div class="relative" style="height: {{ $height }}px">
                @foreach ($ticks as $tick)
                    <div class="absolute inset-x-0 border-t border-line" style="bottom: {{ $tick * 25 }}%"></div>
                @endforeach
                <div class="absolute inset-0 flex items-stretch gap-2">
                    @foreach ($items as $item)
                        @php $percent = max(0, min(100, $item['value'] / $axisMax * 100)); @endphp
                        <div class="relative flex-1">
                            <span class="absolute inset-x-0 text-center text-[12.5px] font-semibold leading-none tabular-nums" style="bottom: calc({{ round($percent, 2) }}% + 4px)">{{ $item['value'] }}{{ $unit }}</span>
                            <div class="absolute inset-x-[15%] bottom-0 rounded-t-md {{ $fills[$tone] ?? $fills['teal'] }}" style="height: {{ round($percent, 2) }}%"></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 flex gap-2 text-[12.5px] text-ink2">
                @foreach ($items as $item)
                    <span class="min-w-0 flex-1 truncate text-center">{{ $item['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>
</figure>
