<x-layouts.learner :title="$quiz->tr('title')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $secondsLeft = $session?->secondsLeft();
    @endphp
    {{-- Exam (F-073): timed on the server. The page shows the time left; the deadline is enforced by the server, not by
         this countdown. Correct answers are never shown, so a retake stays fair. --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-medium text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $lesson->tr('title') }}</a>

        <header class="mt-4 text-center">
            <p class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ __('Exam') }} · {{ $course->tr('title') }}</p>
            <h1 class="mt-4 text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[42px]">{{ $quiz->tr('title') }}</h1>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <x-ui.chip tone="dim">{{ __('Pass mark :percent%', ['percent' => $quiz->pass_percent]) }}</x-ui.chip>
                @if ($quiz->time_limit_minutes)<x-ui.chip tone="dim" icon="calendar">{{ __(':count minutes', ['count' => $quiz->time_limit_minutes]) }}</x-ui.chip>@endif
                @if ($attemptsLeft !== null)<x-ui.chip tone="gold">{{ trans_choice(':count attempt left|:count attempts left', $attemptsLeft) }}</x-ui.chip>@endif
            </div>
        </header>

        @if ($result)
            <section class="card-lift mt-10 rounded-[32px] p-8 text-center" role="status" data-testid="exam-result">
                <h2 class="text-[26px] font-semibold">{{ __('You scored :percent%', ['percent' => $result['score_percent']]) }}</h2>
                <p class="mt-1 text-ink2">{{ $result['passed'] ? __('Well done, you passed the exam.') : __('You did not pass this time.') }}</p>
                @if ($result['late'])<p class="mt-2 text-[14px] text-bad">{{ __('Your answers arrived after the time limit, so they could not be counted.') }}</p>@endif
            </section>
        @endif

        @if ($session)
            <form method="POST" action="{{ route('learn.quiz.attempt', [$enrollment, $lesson]) }}" class="mt-10 space-y-5" data-testid="exam-form">@csrf
                @if ($secondsLeft !== null)
                    <p class="sticky top-2 z-10 mx-auto w-fit rounded-full bg-card px-5 py-2 text-[15px] font-semibold shadow tabular-nums" role="timer" aria-live="off"
                       x-data="{ s: {{ $secondsLeft }} }" x-init="setInterval(() => { if (s > 0) s-- }, 1000)">
                        {{ __('Time left') }}: <span x-text="String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">{{ gmdate('i:s', $secondsLeft) }}</span>
                    </p>
                @endif
                @foreach ($quiz->questions as $i => $question)
                    <fieldset class="card-lift rounded-[24px] p-6 sm:p-7">
                        <legend class="sr-only">{{ $question->tr('prompt') }}</legend>
                        <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-gold-d">{{ __('Question :current of :total', ['current' => $i + 1, 'total' => $quiz->questions->count()]) }}</p>
                        <p class="mt-1 text-[18px] font-semibold leading-snug">{{ $question->tr('prompt') }}</p>
                        <div class="mt-4 space-y-2">
                            @foreach ($question->localizedOptions() as $option)
                                <x-ui.radio-option :name="'answers['.$question->id.']'" :value="$option['index']" :label="$option['text']" />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <div class="flex justify-center pt-2">
                    <button type="submit" class="btn-gold inline-flex min-h-[56px] cursor-pointer items-center gap-2 rounded-full px-9 text-[16px] font-semibold {{ $focus }}"><x-ui.icon name="check" class="h-5 w-5" />{{ __('Hand in the exam') }}</button>
                </div>
            </form>
        @elseif ($attemptsLeft === 0)
            <p class="card-lift mt-10 rounded-[24px] p-6 text-center text-ink2">{{ __('You have used all your attempts for this exam.') }} @if ($best !== null){{ __('Your best score is :percent%.', ['percent' => $best]) }}@endif</p>
        @else
            <form method="POST" action="{{ route('learn.exam.start', [$enrollment, $lesson]) }}" class="mt-10 text-center">@csrf
                <p class="text-ink2">{{ $quiz->time_limit_minutes ? __('The clock starts when you press Start and keeps running if you leave the page.') : __('This exam has no time limit.') }}</p>
                @if ($passed)<p class="mt-2 text-[14px] text-ok">{{ __('You have already passed this exam.') }}</p>@endif
                <button type="submit" class="btn-gold mt-5 inline-flex min-h-[56px] cursor-pointer items-center gap-2 rounded-full px-9 text-[16px] font-semibold {{ $focus }}">{{ __('Start the exam') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
