{{-- Lisan v2 card: card background, 1px line border, radius 20, padding 20. Override padding with a class (p-3). --}}
<div {{ $attributes->class('rounded-[20px] border border-line bg-card p-5') }}>{{ $slot }}</div>
