<x-layouts.learner :title="$quiz->tr('title')">
    @php($isQuran = $course->track->isQuran())
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:py-10">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex min-h-[44px] items-center gap-1 text-[14px] font-medium text-ink2 no-underline hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $lesson->tr('title') }}</a>
        <h1 class="mt-2 text-[28px] font-semibold leading-tight">{{ $quiz->tr('title') }}</h1>
        <div class="mt-3 flex flex-wrap gap-2">
            <x-ui.chip tone="dim">{{ __('Pass mark :percent%', ['percent' => $quiz->pass_percent]) }}</x-ui.chip>
            @if (! $alreadyPassed && $quiz->points_reward > 0)
                <x-ui.chip tone="gold" icon="star">{{ __(':count points for your first pass', ['count' => $quiz->points_reward]) }}</x-ui.chip>
            @endif
        </div>

        @if ($result)
            <x-ui.card class="mt-6 p-6 text-center" role="status">
                <x-ui.icon :name="$result['passed'] ? 'trophy' : 'play'" class="mx-auto h-11 w-11 {{ $result['passed'] ? 'text-gold-x' : 'text-ink2' }}" />
                <h2 class="mt-3 text-[26px] font-semibold">{{ __('You scored :percent%', ['percent' => $result['score_percent']]) }}</h2>
                <p class="mt-1 text-ink2">{{ $result['passed'] ? __('Well done, you passed!') : __('Not quite. Review the lesson and try again.') }}</p>
                @if ($result['points_awarded'] > 0)
                    <x-ui.chip tone="gold" icon="star" class="mt-3">{{ __('+:count points', ['count' => $result['points_awarded']]) }}</x-ui.chip>
                @endif
                <div class="mx-auto mt-4 max-w-xs"><x-ui.meter :value="$result['score_percent']" :tone="$result['passed'] ? 'em' : 'gold'" :label="__('You scored :percent%', ['percent' => $result['score_percent']])" /></div>
                <p class="mt-3 text-[13.5px] text-ink2 tabular-nums">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</p>
            </x-ui.card>

            <div class="mt-4 space-y-3">
                @foreach ($quiz->questions as $i => $question)
                    @php($r = collect($result['results'])->firstWhere('question_id', $question->id))
                    @continue(! $r)
                    <x-ui.card>
                        <x-ui.chip :tone="$r['is_correct'] ? 'ok' : 'bad'" :icon="$r['is_correct'] ? 'check' : 'x'">{{ $r['is_correct'] ? __('Correct') : __('Not correct') }} · {{ $i + 1 }}</x-ui.chip>
                        <p class="mt-3 font-semibold">{{ $question->tr('prompt') }}</p>
                        @unless ($r['is_correct'])
                            <x-ui.radio-option class="mt-2" :name="'review-'.$question->id" :value="$r['correct_index']" :label="collect($question->localizedOptions())->firstWhere('index', $r['correct_index'])['text'] ?? ''" state="good" :stateLabel="__('Correct')" checked />
                        @endunless
                        @if ($r['explanation'])<p class="mt-1 text-[14px] text-ink2">{{ $r['explanation'] }}</p>@endif
                    </x-ui.card>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                @unless ($result['passed'])
                    <x-ui.button :variant="$isQuran ? 'em' : 'primary'" press :href="route('learn.quiz', [$enrollment, $lesson])">{{ __('Try again') }}</x-ui.button>
                @endunless
                <x-ui.button variant="quiet" :href="route('learn.lesson', [$enrollment, $lesson])">{{ __('Back to lesson') }}</x-ui.button>
            </div>
        @else
            <form method="POST" action="{{ route('learn.quiz.attempt', [$enrollment, $lesson]) }}" class="mt-6 space-y-5">@csrf
                @foreach ($quiz->questions as $i => $question)
                    <fieldset class="rounded-[20px] border border-line bg-card p-5">
                        <legend class="sr-only">{{ $question->tr('prompt') }}</legend>
                        <p class="text-[13px] font-semibold text-ink2">{{ __('Question :current of :total', ['current' => $i + 1, 'total' => $quiz->questions->count()]) }}</p>
                        <p class="mt-1 text-[17px] font-semibold">{{ $question->tr('prompt') }}</p>
                        <div class="mt-3 space-y-2">
                            @foreach ($question->localizedOptions() as $option)
                                <x-ui.radio-option :name="'answers['.$question->id.']'" :value="$option['index']" :label="$option['text']" required />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <x-ui.button type="submit" :variant="$isQuran ? 'em' : 'primary'" press icon="check">{{ __('Submit answers') }}</x-ui.button>
            </form>
        @endif
    </div>
</x-layouts.learner>
