@props(['from' => 'in', 'ai' => false, 'translation' => null, 'lang' => null, 'aiLabel' => 'AI'])
{{-- Lisan v2 chat bubble. Props: from in|out (in = the other side, start-aligned; out = me, end-aligned, teal), ai (adds the small indigo "AI" avatar, for in only),
     aiLabel (avatar text), lang (language of the slot text, e.g. "ar" for the 21px Arabic line), translation (small second line). The slot is the message text. --}}
@php
    $out = $from === 'out';
@endphp
<div {{ $attributes->class(['flex items-end gap-2', $out ? 'self-end' : 'self-start']) }}>
    @if ($ai && ! $out)<x-ui.avatar :initials="$aiLabel" size="s" tone="ind" class="!text-[11px]" />@endif
    <div class="max-w-[262px] px-3.5 py-3 {{ $out ? 'rounded-[20px] rounded-ee-[6px] bg-teal text-white' : 'rounded-[20px] rounded-es-[6px] border border-line bg-card text-ink' }}">
        <div @if ($lang) lang="{{ $lang }}" @endif class="{{ $lang === 'ar' ? 'text-[21px] font-medium leading-[1.55]' : 'text-[15px] leading-snug' }}">{{ $slot }}</div>
        @if ($translation)<div dir="auto" class="mt-0.5 text-[13.5px] leading-snug {{ $out ? 'text-white/85' : 'text-ink2' }}">{{ $translation }}</div>@endif
    </div>
</div>
