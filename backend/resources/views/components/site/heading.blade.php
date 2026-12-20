@props(['eyebrow' => null, 'title', 'highlight' => null, 'lead' => null, 'center' => false, 'level' => 'h2', 'id' => null])
{{-- v5 section heading: gold ornament eyebrow, two-tone title (title + highlight in bronze), optional lead. --}}
<div {{ $attributes->class(['flex flex-col gap-3', 'items-center text-center' => $center]) }}>
    @if ($eyebrow)<p @class(['ornament text-[13px] font-semibold uppercase tracking-[0.12em]', 'ornament-start' => ! $center])>{{ $eyebrow }}</p>@endif
    <{{ $level }} @if ($id) id="{{ $id }}" @endif class="max-w-[760px] text-[32px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[42px]">{{ $title }}@if ($highlight) <span class="riwaq-hl">{{ $highlight }}</span>@endif</{{ $level }}>
    @if ($lead)<p class="max-w-[640px] text-[17px] leading-[1.65] text-ink2">{{ $lead }}</p>@endif
</div>
