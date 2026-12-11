{{-- One ayah's text. With approved tajweed pieces each coloured piece names its rule for screen readers via title. --}}
@if (! empty($verse['tajweed']))
    <p class="quran-text flex-1 text-[28px]" lang="ar" dir="rtl" data-testid="ayah-text">@foreach ($verse['tajweed'] as $piece)@if ($piece['rule'])<span data-rule="{{ $piece['rule'] }}" title="{{ \App\Support\TajweedRules::name($piece['rule']) }}" style="color: {{ \App\Support\TajweedRules::colour($piece['rule']) }}">{{ $piece['text'] }}</span>@else{{ $piece['text'] }}@endif@endforeach</p>
@else
    <p class="quran-text flex-1 text-[28px]" lang="ar" dir="rtl" data-testid="ayah-text">{{ $verse['text'] }}</p>
@endif
