@props(['variant' => 'brand'])
@php
    $fill = match ($variant) { 'pro' => '#3346A8', 'quran' => '#0F7B5F', 'light' => '#FFFFFF', default => '#0E5E6F' };
    $glyph = $variant === 'light' ? '#0E5E6F' : '#FFFFFF';
@endphp
{{-- Rounded square with a stylised lām (ل) that doubles as a speech-bubble tail. --}}
<svg {{ $attributes }} viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <rect width="40" height="40" rx="11" fill="{{ $fill }}"/>
    <path d="M24.5 9v14.2c0 4.6-3.4 7.8-8 7.8-3.3 0-6-1.9-7-4.6" stroke="{{ $glyph }}" stroke-width="3.4" stroke-linecap="round"/>
    <circle cx="30" cy="30" r="2.6" fill="{{ $variant === 'quran' ? '#C8963E' : $glyph }}"/>
</svg>
