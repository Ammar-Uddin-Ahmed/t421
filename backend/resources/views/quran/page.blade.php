<x-layouts.learner :title="__('quran_study.page_n', ['n' => $page['page']])">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    {{-- Mushaf page view (F-003): page breaks from an approved layout edition; the text is the Tanzil text. --}}
    <div class="mx-auto max-w-[760px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.page_n', ['n' => $page['page']]), 'eyebrow' => __('quran_study.mushaf'), 'back' => route('quran.index')])
        @if (! $page['available'])
            @include('quran.partials.empty', ['what' => __('quran_study.mushaf_layouts'), 'testid' => 'mushaf-empty'])
        @else
            <section class="rounded-[28px] bg-quran-ground p-6" aria-label="{{ __('quran_study.page_n', ['n' => $page['page']]) }}" dir="rtl">
                @foreach ($page['segments'] as $seg)
                    @foreach ($seg['verses'] as $v)
                        @if ($v['bismillah'])<p class="quran-text text-center text-[26px]" lang="ar">{{ $v['bismillah'] }}</p>@endif
                        <span class="quran-text text-[26px] leading-[2.2]" lang="ar">{{ $v['text'] }} <span class="text-gold-x" aria-label="{{ __('quran_study.ayah_n', ['n' => $v['ayah']]) }}">﴿{{ $v['ayah'] }}﴾</span></span>
                    @endforeach
                @endforeach
            </section>
            <p class="mt-2 text-[12.5px] text-ink2">{{ config('quran.credit_line') }} · {{ $page['layout']['source']['attribution'] }}</p>
            <nav class="mt-6 flex justify-between gap-3" aria-label="{{ __('Pages') }}">
                @if ($page['page'] > 1)<a href="{{ route('quran.page', $page['page'] - 1) }}" class="btn-outline inline-flex min-h-[48px] items-center rounded-full bg-card px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.previous') }}</a>@else<span></span>@endif
                @if ($page['page'] < $page['pages'])<a href="{{ route('quran.page', $page['page'] + 1) }}" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.next') }}</a>@endif
            </nav>
        @endif
    </div>
</x-layouts.learner>
