<x-layouts.learner :title="__('quran_study.tafsir').' · '.$meta->surah.':'.$ayah">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    {{-- Tafsir (F-006) with its named author and short or detailed level; explanations for children (F-011) when published. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.tafsir').' · '.$meta->surah.':'.$ayah, 'back' => route('quran.read', ['surah' => $meta->surah, 'from' => $ayah - (($ayah - 1) % 20)])])
        @if ($verse)
            <section class="mb-6 rounded-[24px] bg-quran-ground p-5" aria-label="{{ __('quran_study.quran_text') }}">
                <div class="flex" dir="rtl">@include('quran.partials.ayah-text', ['verse' => $verse])</div>
                <p class="mt-2 text-[12.5px] text-ink2">{{ config('quran.credit_line') }}</p>
            </section>
        @endif

        @if (! $tafsir['available'])
            @include('quran.partials.empty', ['what' => __('quran_study.tafsir'), 'testid' => 'tafsir-empty'])
        @else
            <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('quran_study.tafsir') }}">
                @foreach (['short', 'detailed'] as $level)
                    <a href="{{ route('quran.tafsir', [$meta->surah, $ayah, 'edition' => $tafsir['edition']['code'], 'level' => $level]) }}" @if ($tafsir['level'] === $level) aria-current="true" @endif class="{{ $tafsir['level'] === $level ? 'btn-gold' : 'btn-outline bg-card' }} inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('quran_study.tafsir_'.$level) }}</a>
                @endforeach
            </div>
            <article class="rounded-[24px] bg-card p-5" data-testid="tafsir-text">
                <h2 class="text-[17px] font-semibold">{{ $tafsir['edition']['name'] }}</h2>
                <p class="text-[13.5px] text-ink2">{{ __('quran_study.by', ['name' => $tafsir['edition']['source']['author'] ?? $tafsir['edition']['source']['name']]) }} · {{ $tafsir['edition']['source']['attribution'] }}</p>
                @forelse ($tafsir['entries'] as $e)
                    <p class="mt-3 whitespace-pre-line text-[15.5px]" dir="auto">{{ $e['text'] }}</p>
                @empty
                    <p class="mt-3 text-ink2">{{ __('Nothing yet.') }}</p>
                @endforelse
            </article>
        @endif

        @foreach ($explanations as $x)
            <article class="mt-4 rounded-[24px] bg-gold-t p-5" data-testid="kids-explanation">
                <p class="text-[12.5px] font-semibold uppercase tracking-[0.1em]">{{ __('quran_study.kids_explanation') }}</p>
                <h2 class="text-[17px] font-semibold">{{ $x['title'] }}</h2>
                <p class="mt-2 text-[15.5px]" dir="auto">{{ $x['body'] }}</p>
            </article>
        @endforeach
    </div>
</x-layouts.learner>
