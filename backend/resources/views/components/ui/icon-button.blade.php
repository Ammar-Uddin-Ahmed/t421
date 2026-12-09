@props(['label', 'icon' => null, 'href' => null, 'round' => false, 'type' => 'button'])
{{-- Lisan v2 icon button, 44x44 minimum. Props: label (REQUIRED, becomes aria-label), icon (x-ui.icon name; or put markup in the slot), href (renders <a>), round (circle). --}}
@php
    $classes = [
        'raise-round inline-flex h-11 w-11 flex-none cursor-pointer items-center justify-center border border-line bg-card p-0 text-ink no-underline',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper',
        $round ? 'rounded-full' : 'rounded-[14px]',
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>@if ($icon)<x-ui.icon :name="$icon" class="h-5 w-5" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>@if ($icon)<x-ui.icon :name="$icon" class="h-5 w-5" />@endif{{ $slot }}</button>
@endif
