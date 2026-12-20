<x-layouts.learner :title="__('quran_study.title')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    {{-- Quran website home (F-001 to F-023): surah list and the study tools that are switched on. Text from Tanzil only. --}}
    <div class="mx-auto max-w-[1000px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.title'), 'eyebrow' => config('quran.credit_line')])

        <nav aria-label="{{ __('quran_study.tools') }}" class="mb-8">
            <ul class="flex flex-wrap gap-2">
                @foreach ($tools as $tool => $on)
                    @php($route = ['bookmarks' => 'quran.bookmarks', 'hifz' => 'quran.hifz', 'qaida' => 'quran.qaida', 'tajweed' => 'quran.tajweed', 'duas' => 'quran.duas', 'mushaf' => 'quran.page', 'sources' => 'quran.sources'][$tool])
                    @php($label = ['bookmarks' => __('quran_study.bookmarks'), 'hifz' => __('quran_study.hifz'), 'qaida' => __('quran_study.qaida'), 'tajweed' => __('quran_study.tajweed'), 'duas' => __('quran_study.duas'), 'mushaf' => __('quran_study.mushaf'), 'sources' => __('quran_study.sources')][$tool])
                    <li><a href="{{ $tool === 'mushaf' ? route($route, 1) : route($route) }}" data-testid="quran-tool-{{ $tool }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ $label }}</a></li>
                @endforeach
                @if ($tools['qaida'] ?? false)
                    <li><a href="{{ route('quran.makharij') }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('quran_study.makharij') }}</a></li>
                @endif
            </ul>
        </nav>

        <h2 class="mb-3 text-[20px] font-semibold">{{ __('quran_study.choose_surah') }}</h2>
        @if ($surahs->isEmpty())
            <p class="text-ink2">{{ __('Nothing yet.') }}</p>
        @endif
        <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-testid="quran-surahs">
            @foreach ($surahs as $s)
                <li>
                    <a href="{{ route('quran.read', $s->surah) }}" class="card-lift flex min-h-[60px] items-center gap-3 rounded-[20px] px-4 py-2 text-ink no-underline {{ $focus }}">
                        <span class="grid h-9 w-9 flex-none place-items-center rounded-full border-[1.5px] border-gold text-[13px] font-semibold tabular-nums text-gold-x" aria-hidden="true">{{ $s->surah }}</span>
                        <span class="flex-1"><span class="block text-[14px] text-ink2">{{ $s->name_transliteration ?? __('quran_study.surah_n', ['n' => $s->surah]) }}</span></span>
                        <span class="quran-text text-[22px]" lang="ar" dir="rtl">{{ $s->name_ar }}</span>
                        <span class="sr-only">{{ __('quran_study.surah_n', ['n' => $s->surah]) }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts.learner>
