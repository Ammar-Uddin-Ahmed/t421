<x-layouts.learner :title="__($test['mode'] === 'hidden' ? 'quran_study.test_hidden' : 'quran_study.test_random')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    {{-- F-019 test: the learner recites from memory, reveals the answer (a native <details>, no script) and grades themselves. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __($test['mode'] === 'hidden' ? 'quran_study.test_hidden' : 'quran_study.test_random'), 'eyebrow' => __('quran_study.surah_n', ['n' => $test['surah']]).' · '.($meta?->name_transliteration ?? ''), 'back' => route('quran.hifz')])
        <p class="-mt-4 mb-4 text-ink2">{{ __($test['mode'] === 'hidden' ? 'quran_study.test_hidden_intro' : 'quran_study.test_random_intro') }}</p>
        <section class="rounded-[24px] bg-quran-ground p-5" aria-label="{{ __('quran_study.quran_text') }}">
            @if ($test['prompt'])
                <p class="text-[13px] text-ink2">{{ __('quran_study.ayah_n', ['n' => $test['prompt_ayah']]) }}</p>
                <p class="quran-text text-[28px]" lang="ar" dir="rtl" data-testid="hifz-prompt">{{ $test['prompt'] }}</p>
            @else
                <p class="quran-text text-[28px]" lang="ar" dir="rtl" data-testid="hifz-prompt">{{ $meta?->name_ar }}</p>
            @endif
            <details class="mt-4 rounded-2xl bg-card p-3" data-testid="hifz-answer">
                <summary class="min-h-[44px] cursor-pointer content-center font-semibold">{{ __('quran_study.reveal') }}</summary>
                @foreach ($test['answer'] as $a)
                    <p class="quran-text mt-2 text-[26px]" lang="ar" dir="rtl">{{ $a['text'] }} <span class="text-[14px] text-gold-x">({{ $a['ayah'] }})</span></p>
                @endforeach
            </details>
        </section>
        <form method="POST" action="{{ route('quran.hifz.record') }}" class="mt-4 flex flex-wrap gap-2">@csrf
            <input type="hidden" name="mode" value="{{ $test['mode'] }}"><input type="hidden" name="surah" value="{{ $test['surah'] }}"><input type="hidden" name="ayah" value="{{ $test['ayah'] }}">
            @foreach (['again', 'hard', 'good', 'easy'] as $g)<button type="submit" name="grade" value="{{ $g }}" class="btn-outline min-h-[48px] rounded-full bg-card px-5 font-semibold {{ $focus }}">{{ __('quran_study.grade_'.$g) }}</button>@endforeach
        </form>
        <p class="mt-4 text-[12.5px] text-ink2">{{ config('quran.credit_line') }}</p>
    </div>
</x-layouts.learner>
