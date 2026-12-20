@props(['entries', 'topLabel' => 'Top', 'youLabel' => 'You', 'label' => null])
{{-- Lisan v2 podium: the top 3 shown in the order 2, 1, 3. Props: entries = [['name' => 'Bilal H.' (already shortened "First L."), 'initials' => 'BH', 'points' => '1,420', 'me' => false]]
     given in rank order (1st, 2nd, 3rd), topLabel (chip over 1st), youLabel (replaces the name when me is true), label (list name). The rank number is shown inside each block. --}}
@php
    $blocks = [
        1 => ['order-2', 'h-[60px] bg-gold text-brand-900 text-[24px]', 54],
        2 => ['order-1', 'h-11 bg-podium text-ink text-[20px]', 46],
        3 => ['order-3', 'h-8 bg-gold-t text-gold-x text-[20px]', 46],
    ];
@endphp
<ol {{ $attributes->class('grid grid-cols-3 items-end gap-2.5 pt-1') }} @if ($label) aria-label="{{ $label }}" @endif>
    @foreach (array_slice($entries, 0, 3) as $index => $entry)
        @php
            $rank = $index + 1;
            [$order, $block, $px] = $blocks[$rank];
            $me = (bool) ($entry['me'] ?? false);
        @endphp
        <li class="flex min-w-0 flex-col items-center gap-1.5 {{ $order }}">
            @if ($rank === 1)<x-ui.chip tone="gold" class="!min-h-[24px] !text-[12px]">{{ $topLabel }}</x-ui.chip>@endif
            <x-ui.avatar :initials="$entry['initials']" :size="$px" :me="$me" class="{{ $rank === 1 ? 'shadow-[0_0_0_3px_var(--gold)]' : '' }} {{ $me ? 'shadow-[0_0_0_3px_var(--teal)]' : '' }}" />
            <span dir="auto" class="max-w-full truncate text-[13.5px] font-semibold leading-tight {{ $me ? 'text-teal-x' : '' }}">{{ $me ? $youLabel : $entry['name'] }}</span>
            <span class="text-[12.5px] leading-none tabular-nums text-ink2">{{ $entry['points'] }}</span>
            <div class="flex w-full items-center justify-center rounded-t-[14px] font-semibold tabular-nums {{ $block }}">{{ $rank }}</div>
        </li>
    @endforeach
</ol>
