@props(['class' => ''])
{{-- V4 decorative mosque skyline for the bottom of a hero panel. Aria-hidden, takes currentColor, absolutely positioned: put it inside a
     `relative overflow-hidden` panel and keep the text above it. It is drawn in a darker tone at low opacity so white text on the panel keeps AA contrast. --}}
<svg {{ $attributes->class(['skyline pointer-events-none absolute inset-x-0 bottom-0 h-auto w-full text-[#243d36] opacity-35 rtl:-scale-x-100']) }} viewBox="0 0 400 120" preserveAspectRatio="xMidYMax slice" fill="currentColor" stroke="currentColor" aria-hidden="true" focusable="false">
    <path d="M0 120V96h400v24z"/><path d="M40 96a38 38 0 0 1 76 0z"/><path d="M142 96V28l8-22 8 22v68z"/><path d="M182 96a58 58 0 0 1 116 0z"/><path d="M238 40v-18" fill="none" stroke-width="2"/><path d="M318 96a26 26 0 0 1 52 0z"/><path d="M372 96V40l7-18 7 18v56z"/>
</svg>
