@props(['code'])
{{-- Which app something belongs to. The shape tells them apart as well as the colour: Pro is a square tag, Quran a round outline. --}}
@if (in_array($code, ['pro', 'quran'], true))
    <span {{ $attributes->class(['lisan-app', "lisan-app--{$code}"]) }}>{{ $code === 'pro' ? __('Pro') : __('Quran') }}</span>
@endif
