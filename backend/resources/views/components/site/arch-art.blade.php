@props(['tone' => 'accent'])
{{-- v5 decorative arch: a mihrab-shaped panel with the star lattice and a hairline gold frame. Decorative; put content in the slot. --}}
<div {{ $attributes->class(['arch frame-gold relative overflow-hidden', 'bg-[var(--accent)] text-white' => $tone === 'accent', 'bg-ink-surface text-white' => $tone === 'ink', 'bg-[var(--accent-t)] text-ink' => $tone === 'soft']) }}>
    <x-star-pattern />
    <div class="absolute inset-3 arch border border-[color-mix(in_srgb,var(--gold)_50%,transparent)]" aria-hidden="true"></div>
    <div class="relative h-full">{{ $slot }}</div>
</div>
