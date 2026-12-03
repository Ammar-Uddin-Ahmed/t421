@props(['label', 'sublabel' => null, 'icon' => null, 'tone' => 'teal', 'href' => null])
{{-- Lisan v2 settings row (min 60px): icon tile + label + sublabel + trailing slot. Props: label, sublabel, icon, tone (icon-tile tone), href (whole row becomes a link with a chevron,
     unless a trailing slot is given). Slot "trailing": a switch, chip or value. Do not nest interactive controls inside a row that has an href. --}}
@php
    $classes = ['flex min-h-[60px] items-center gap-3 py-2 text-ink no-underline', 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper' => (bool) $href];
@endphp
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class($classes) }}>
    @if ($icon)<x-ui.icon-tile :icon="$icon" :tone="$tone" />@endif
    <span class="min-w-0 flex-1">
        <span class="block text-[15px] font-medium">{{ $label }}</span>
        @if ($sublabel)<span class="block text-[13.5px] leading-snug text-ink2">{{ $sublabel }}</span>@endif
    </span>
    @isset($trailing)
        {{ $trailing }}
    @elseif ($href)
        <x-ui.icon name="chevron" class="h-5 w-5 flex-none text-ink2" />
    @endisset
</{{ $href ? 'a' : 'div' }}>
