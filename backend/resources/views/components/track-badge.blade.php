@props(['track'])
@php $isQuran = $track->code === \App\Models\Track::QURAN; @endphp
<span {{ $attributes->class(['pill', 'bg-quran-100 text-quran-ink' => $isQuran, 'bg-pro-100 text-pro-ink' => ! $isQuran]) }}>
    <x-lisan-icon :name="$isQuran ? 'moon' : 'briefcase'" class="h-3.5 w-3.5" />
    {{ $track->tr('name') }}
    @unless ($isQuran)
        {{-- Pro is teal like the rest of the Arabic app, so a small gold chip keeps it recognisable. --}}
        <span class="rounded-full bg-gold-t px-1.5 text-[10px] font-bold leading-4 text-gold-x">PRO</span>
    @endunless
</span>
