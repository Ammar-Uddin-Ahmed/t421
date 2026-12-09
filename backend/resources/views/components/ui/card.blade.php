{{-- Lisan card (glass in V4): translucent fill, lit border, blurred backdrop, radius 20, padding 20. Override padding with a class (p-3). --}}
<div {{ $attributes->class('glass rounded-[20px] p-5') }}>{{ $slot }}</div>
