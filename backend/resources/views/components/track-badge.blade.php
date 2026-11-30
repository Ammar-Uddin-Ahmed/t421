@props(['track'])
@php $isQuran = $track->code === \App\Models\Track::QURAN; @endphp
<span {{ $attributes->class(['pill', 'bg-quran-100 text-quran-700' => $isQuran, 'bg-pro-100 text-pro-700' => ! $isQuran]) }}>
    <x-lisan-icon :name="$isQuran ? 'moon' : 'briefcase'" class="h-3.5 w-3.5" />
    {{ $track->tr('name') }}
</span>
