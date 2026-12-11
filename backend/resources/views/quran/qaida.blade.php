<x-layouts.learner :title="__('quran_study.qaida')">
    {{-- Qaida pathway (F-013) built from the alphabet (F-033): letters, shapes, vowels, tanween, sukun, shadda, long vowels. --}}
    <div class="mx-auto max-w-[1000px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.qaida'), 'back' => route('quran.index')])
        <p class="-mt-4 mb-6 text-[14px] text-ink2">{{ __('quran_study.media_pending') }} <a href="{{ route('alphabet') }}" class="font-semibold text-[var(--accent-ink)]">{{ __('Arabic alphabet') }}</a></p>
        @foreach ($lessons as $i => $lesson)
            <section class="mb-8" aria-labelledby="qaida-{{ $lesson['key'] }}" data-testid="qaida-{{ $lesson['key'] }}">
                <h2 id="qaida-{{ $lesson['key'] }}" class="text-[20px] font-semibold">{{ $i + 1 }}. {{ $lesson['title'] }}</h2>
                <p class="text-[14px] text-ink2">{{ $lesson['intro'] }}</p>
                <ol class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6" dir="rtl">
                    @foreach ($lesson['items'] as $item)
                        <li class="rounded-[18px] bg-card p-3 text-center"><span class="block text-[30px] leading-tight" lang="ar">{{ $item['text'] }}</span><span class="block text-[12px] text-ink2" dir="ltr">{{ $item['label'] }}</span></li>
                    @endforeach
                </ol>
            </section>
        @endforeach
    </div>
</x-layouts.learner>
