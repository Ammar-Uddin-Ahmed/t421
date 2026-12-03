@props(['track'])
@php $isQuran = $track->code === \App\Models\Track::QURAN; @endphp
<x-ui.chip :tone="$isQuran ? 'em' : 'teal'" :icon="$isQuran ? 'moon' : 'briefcase'" {{ $attributes }}>
    {{ $track->tr('name') }}
    @unless ($isQuran)
        {{-- Pro is teal like the rest of the Arabic app, so a small gold chip keeps it recognisable. --}}
        <span class="rounded-full bg-gold-t px-1.5 text-[10px] font-bold leading-4 text-gold-x">PRO</span>
    @endunless
</x-ui.chip>
