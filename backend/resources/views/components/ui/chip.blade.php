@props(['tone' => 'neutral', 'href' => null, 'button' => false, 'icon' => null])
{{-- Lisan v2 chip. Props: tone neutral|teal|gold|flame|em|ind|ok|bad|dim|on|dark, icon (x-ui.icon name), href (renders <a>) or button (renders <button>): both are
     tappable and 44px high; a plain chip is a 30px <span> label. --}}
@php
    $tones = [
        'neutral' => 'bg-card text-ink shadow-[inset_0_0_0_1px_var(--line)]',
        'teal' => 'bg-teal-t text-teal-x',
        'gold' => 'bg-gold-t text-gold-x',
        'flame' => 'bg-flame-t text-flame-x',
        'em' => 'bg-em-t text-em-x',
        'ind' => 'bg-ind-t text-ind-x',
        'ok' => 'bg-ok-t text-ok',
        'bad' => 'bg-bad-t text-bad',
        'dim' => 'bg-sunk text-ink2',
        'on' => 'bg-teal text-white',
        'dark' => 'bg-white/15 text-white',
    ];
    $tappable = $href || $button;
    $classes = [
        'inline-flex items-center gap-1.5 rounded-full font-medium leading-none whitespace-nowrap no-underline',
        $tones[$tone] ?? $tones['neutral'],
        $tappable ? 'min-h-[44px] cursor-pointer px-4 text-[14px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper' : 'min-h-[30px] px-3 text-[13px]',
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>@if ($icon)<x-ui.icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</a>
@elseif ($button)
    <button type="button" {{ $attributes->class($classes) }}>@if ($icon)<x-ui.icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</button>
@else
    <span {{ $attributes->class($classes) }}>@if ($icon)<x-ui.icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</span>
@endif
