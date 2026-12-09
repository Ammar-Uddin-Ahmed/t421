@props(['variant' => 'primary', 'size' => 'md', 'press' => false, 'href' => null, 'disabled' => false, 'icon' => null, 'iconEnd' => null, 'full' => false, 'type' => 'button'])
{{-- Lisan v2 button. Props: variant primary|gold|quiet|clear|link|em|ind|ink, size sm(44)|md(48)|lg(56), press (3px solid base, learner surfaces only),
     href (renders <a>; ignored when disabled), disabled, icon / iconEnd (x-ui.icon names, leading/trailing), full (full width), type. --}}
@php
    $variants = [
        'primary' => 'bg-teal text-white',
        'gold' => 'bg-gold text-brand-900',
        'em' => 'bg-em text-white',
        'ind' => 'bg-ind text-white',
        'ink' => 'bg-ink text-paper',
        'quiet' => 'bg-card text-teal-x shadow-[inset_0_0_0_1.5px_var(--line2)]',
        'clear' => 'bg-transparent text-white shadow-[inset_0_0_0_1.5px_rgb(255_255_255/0.4)]',
        'link' => 'bg-transparent text-teal-x px-1.5',
    ];
    $presses = [
        'primary' => 'shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_3px_0_var(--teal-d)]',
        'gold' => 'shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_3px_0_var(--gold-d)]',
        'em' => 'shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_3px_0_var(--em-d)]',
        'ind' => 'shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_3px_0_var(--ind-x)]',
        'quiet' => 'shadow-[inset_0_0_0_1.5px_var(--line2),0_3px_0_var(--line2)]',
    ];
    $sizes = [
        'sm' => 'min-h-[44px] rounded-xl px-4 text-[14px]',
        'md' => 'min-h-[48px] rounded-[14px] px-5 text-[15px]',
        'lg' => 'min-h-[56px] rounded-2xl px-[26px] text-[16.5px]',
    ];
    $classes = [
        'items-center justify-center gap-2 font-semibold leading-none whitespace-nowrap no-underline',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper',
        'motion-safe:transition-transform motion-safe:active:translate-y-px',
        $full ? 'flex w-full' : 'inline-flex',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $press ? ($presses[$variant] ?? '') : (in_array($variant, ['primary', 'gold', 'em', 'ind', 'ink'], true) ? 'shadow-[inset_0_1px_0_rgb(255_255_255/0.3)]' : ''),
        $disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
    ];
    $asLink = $href && ! $disabled;
@endphp
@if ($asLink)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="h-5 w-5" />@endif{{ $slot }}@if ($iconEnd)<x-ui.icon :name="$iconEnd" class="h-5 w-5" />@endif
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="h-5 w-5" />@endif{{ $slot }}@if ($iconEnd)<x-ui.icon :name="$iconEnd" class="h-5 w-5" />@endif
    </button>
@endif
