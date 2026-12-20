<x-layouts.learner :title="__('Focus areas')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- Weak-spot detection (F-064): the lessons the learner finds hardest, from their own quiz answers, review lapses and
         word-match scores, each with the next thing to do about it. --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Made from your answers') }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Focus areas') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('The lessons you find hardest right now, from your quizzes, reviews and games. They change as you practise.') }}</p>
        </header>

        @if ($spots === [])
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6 text-center" data-testid="focus-empty">
                <h2 class="text-[19px] font-semibold">{{ __('Nothing stands out yet') }}</h2>
                <p class="mt-1 text-[14.5px] text-ink2">{{ __('Take quizzes, review phrases and play word match: anything you find hard will show up here.') }}</p>
                <a href="{{ route('dashboard') }}" class="btn-outline mt-4 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Back to my dashboard') }}</a>
            </section>
        @else
            <ol class="mt-6 flex flex-col gap-4" data-testid="focus-list">
                @foreach ($spots as $spot)
                    <li class="card-lift rounded-[24px] p-6" data-testid="focus-spot" aria-labelledby="spot-{{ $spot['lesson_id'] }}">
                        <p class="text-[13px] text-ink2">{{ $spot['course'] }}</p>
                        <h2 id="spot-{{ $spot['lesson_id'] }}" class="mt-1 text-[19px] font-semibold">{{ $spot['lesson'] }}</h2>
                        <ul class="mt-3 flex flex-col gap-2 text-[14.5px]">
                            @if ($spot['quiz'])
                                <li data-testid="focus-quiz">
                                    <span class="font-semibold">{{ __('Quiz: :wrong of :total answers were wrong', ['wrong' => $spot['quiz']['wrong'], 'total' => $spot['quiz']['total']]) }}</span>
                                    @if ($spot['quiz']['questions'])
                                        <ul class="mt-1 list-disc ps-5 text-ink2">@foreach ($spot['quiz']['questions'] as $question)<li>{{ $question }}</li>@endforeach</ul>
                                    @endif
                                </li>
                            @endif
                            @if ($spot['phrases'])
                                <li data-testid="focus-phrases">
                                    <span class="font-semibold">{{ __('Phrases you keep forgetting') }}</span>
                                    <ul class="mt-1 flex flex-col gap-1">
                                        @foreach ($spot['phrases'] as $phrase)
                                            <li class="flex flex-wrap items-baseline gap-x-3"><span class="font-arabic text-[20px]" lang="ar" dir="rtl">{{ $phrase['text_ar'] }}</span><span class="text-ink2">{{ $phrase['meaning'] }}</span></li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif
                            @if ($spot['game'])
                                <li data-testid="focus-game"><span class="font-semibold">{{ __('Word match: :correct of :total last time', ['correct' => $spot['game']['correct'], 'total' => $spot['game']['total']]) }}</span></li>
                            @endif
                        </ul>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="{{ route('learn.lesson', [$spot['enrollment_id'], $spot['lesson_id']]) }}" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Go over the lesson') }}</a>
                            @if ($spot['quiz'])<a href="{{ route('learn.quiz', [$spot['enrollment_id'], $spot['lesson_id']]) }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Try the quiz again') }}</a>@endif
                            @if ($spot['phrases'])<a href="{{ route('review') }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Review') }}</a>@endif
                            @if ($spot['game'])<a href="{{ route('learn.game', [$spot['enrollment_id'], $spot['lesson_id']]) }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Play word match') }}</a>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</x-layouts.learner>
