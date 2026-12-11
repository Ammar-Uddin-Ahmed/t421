<x-layouts.learner :title="$quiz->tr('title')">
    @php
        $isQuran = $course->track->isQuran();
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Quiz (design v5): a centred column with an ornament header; questions as numbered cards, the result as an arch
         medallion with the score, then the review of wrong answers. --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-medium text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $lesson->tr('title') }}</a>

        <header class="mt-4 text-center">
            <p class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ $course->tr('title') }}</p>
            <h1 class="mt-4 text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[42px]">{{ $quiz->tr('title') }}</h1>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <x-ui.chip tone="dim">{{ __('Pass mark :percent%', ['percent' => $quiz->pass_percent]) }}</x-ui.chip>
                @if (! $alreadyPassed && $quiz->points_reward > 0)
                    <x-ui.chip tone="gold" icon="star">{{ __(':count points for your first pass', ['count' => $quiz->points_reward]) }}</x-ui.chip>
                @endif
            </div>
        </header>

        @if ($result)
            <section class="card-lift mt-10 overflow-hidden rounded-[32px] p-8 text-center" role="status">
                <div @class(['arch-sm frame-gold relative mx-auto flex h-44 w-36 flex-col items-center justify-center overflow-hidden', 'wash-gold' => $result['passed'], 'bg-sunk' => ! $result['passed']])>
                    <x-star-pattern light />
                    <x-ui.icon :name="$result['passed'] ? 'trophy' : 'refresh'" class="relative h-9 w-9 {{ $result['passed'] ? 'text-gold-x' : 'text-ink2' }}" />
                    <span class="relative mt-2 text-[30px] font-semibold tabular-nums">{{ $result['score_percent'] }}%</span>
                </div>
                <h2 class="mt-6 text-[26px] font-semibold">{{ __('You scored :percent%', ['percent' => $result['score_percent']]) }}</h2>
                <p class="mt-1 text-ink2">{{ $result['passed'] ? __('Well done, you passed!') : __('Not quite. Review the lesson and try again.') }}</p>
                @if ($result['points_awarded'] > 0)
                    <x-ui.chip tone="gold" icon="star" class="mt-3">{{ __('+:count points', ['count' => $result['points_awarded']]) }}</x-ui.chip>
                @endif
                <div class="mx-auto mt-5 max-w-xs"><x-ui.meter :value="$result['score_percent']" :tone="$result['passed'] ? 'em' : 'gold'" :label="__('You scored :percent%', ['percent' => $result['score_percent']])" /></div>
                <p class="mt-3 text-[13.5px] text-ink2 tabular-nums">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</p>
            </section>

            <div class="mt-6 space-y-4">
                @foreach ($quiz->questions as $i => $question)
                    @php($r = collect($result['results'])->firstWhere('question_id', $question->id))
                    @continue(! $r)
                    <div class="card-lift flex gap-5 rounded-[24px] p-6">
                        <span class="text-[30px] font-semibold leading-none text-gold-d tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="min-w-0 flex-1">
                            <x-ui.chip :tone="$r['is_correct'] ? 'ok' : 'bad'" :icon="$r['is_correct'] ? 'check' : 'x'">{{ $r['is_correct'] ? __('Correct') : __('Not correct') }} · {{ $i + 1 }}</x-ui.chip>
                            <p class="mt-3 font-semibold">{{ $question->tr('prompt') }}</p>
                            @unless ($r['is_correct'])
                                <x-ui.radio-option
                                    class="mt-2"
                                    :name="'review-'.$question->id"
                                    :value="$r['chosen_index']"
                                    :label="__('Your answer: ').(collect($question->localizedOptions())->firstWhere('index', $r['chosen_index'])['text'] ?? __('No answer'))"
                                    state="bad"
                                    :stateLabel="__('Not correct')"
                                    checked
                                />
                                <x-ui.radio-option class="mt-2" :name="'review-'.$question->id" :value="$r['correct_index']" :label="collect($question->localizedOptions())->firstWhere('index', $r['correct_index'])['text'] ?? ''" state="good" :stateLabel="__('Correct')" checked />
                            @endunless
                            @if ($r['explanation'])<p class="mt-1 text-[14px] text-ink2">{{ $r['explanation'] }}</p>@endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @unless ($result['passed'])
                    <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="btn-gold inline-flex min-h-[52px] items-center gap-2 rounded-full px-7 text-[15px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="refresh" class="h-5 w-5" />{{ __('Try again') }}</a>
                @endunless
                <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="btn-outline inline-flex min-h-[52px] items-center rounded-full px-7 text-[15px] font-semibold no-underline {{ $focus }}">{{ __('Back to lesson') }}</a>
            </div>
        @else
            <form method="POST" action="{{ route('learn.quiz.attempt', [$enrollment, $lesson]) }}" class="mt-10 space-y-5">@csrf
                @foreach ($quiz->questions as $i => $question)
                    <fieldset class="card-lift rounded-[24px] p-6 sm:p-7">
                        <legend class="sr-only">{{ $question->tr('prompt') }}</legend>
                        <div class="flex items-start gap-5">
                            <span class="text-[34px] font-semibold leading-none text-gold-d tabular-nums" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-gold-d">{{ __('Question :current of :total', ['current' => $i + 1, 'total' => $quiz->questions->count()]) }}</p>
                                <p class="mt-1 text-[18px] font-semibold leading-snug">{{ $question->tr('prompt') }}</p>
                                <div class="mt-4 space-y-2">
                                    @foreach ($question->localizedOptions() as $option)
                                        <x-ui.radio-option :name="'answers['.$question->id.']'" :value="$option['index']" :label="$option['text']" required />
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </fieldset>
                @endforeach
                <div class="flex justify-center pt-2">
                    <button type="submit" class="btn-gold inline-flex min-h-[56px] cursor-pointer items-center gap-2 rounded-full px-9 text-[16px] font-semibold {{ $focus }}"><x-ui.icon name="check" class="h-5 w-5" />{{ __('Submit answers') }}</button>
                </div>
            </form>
        @endif
    </div>
</x-layouts.learner>
