@props(['track'])
@php $isQuran = $track->code === \App\Models\Track::QURAN; @endphp
<span {{ $attributes->class(['pill', 'bg-quran-100 text-quran-ink' => $isQuran, 'bg-pro-100 text-pro-ink' => ! $isQuran]) }}>
    <x-lisan-icon :name="$isQuran ? 'moon' : 'briefcase'" class="h-3.5 w-3.5" />
    {{ $track->tr('name') }}
</span>
