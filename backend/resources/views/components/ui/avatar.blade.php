@props(['initials', 'size' => 'm', 'me' => false, 'tone' => 'teal'])
{{-- Lisan v2 avatar with initials. Props: initials, size s(32)|m(40)|l(56) or a pixel number (e.g. 46), me (gold "you" variant), tone teal|ind (ind = AI). Decorative: put the person's name next to it. --}}
@php
    $px = ['s' => 32, 'm' => 40, 'l' => 56][$size] ?? (int) $size;
    $fontSize = ['s' => 12, 'm' => 14, 'l' => 19][$size] ?? round($px * 0.34);
    $colour = $me ? 'bg-gold-t text-gold-x' : ($tone === 'ind' ? 'bg-ind-t text-ind-x' : 'bg-teal-t text-teal-x');
@endphp
<span {{ $attributes->class(['raise-tile inline-flex flex-none items-center justify-center rounded-full font-semibold leading-none', $colour]) }}
      style="width: {{ $px }}px; height: {{ $px }}px; font-size: {{ $fontSize }}px">{{ $initials }}</span>
