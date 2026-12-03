<x-layouts.app :title="$quiz->tr('title')">
    @php($isQuran = $course->track->isQuran())
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-lisan-icon name="chevron" class="h-4 w-4 rotate-180" />{{ $lesson->tr('title') }}</a>
        <h1 class="mt-3 text-2xl font-extrabold">{{ $quiz->tr('title') }}</h1>
        <div class="mt-2 flex flex-wrap gap-2">
            <span class="pill bg-sand-100 text-ink">{{ __('Pass mark :percent%', ['percent' => $quiz->pass_percent]) }}</span>
            @if (! $alreadyPassed && $quiz->points_reward > 0)
                <span class="pill bg-gold-100 text-gold-500"><x-lisan-icon name="star" class="h-3.5 w-3.5" />{{ __(':count points for your first pass', ['count' => $quiz->points_reward]) }}</span>
            @endif
        </div>

        @if ($result)
            <section class="card mt-6 p-6 text-center">
                <x-lisan-icon :name="$result['passed'] ? 'trophy' : 'play'" class="mx-auto h-11 w-11 {{ $result['passed'] ? 'text-gold-500' : 'text-muted' }}" />
                <h2 class="mt-3 text-2xl font-extrabold">{{ __('You scored :percent%', ['percent' => $result['score_percent']]) }}</h2>
                <p class="mt-1 text-muted">{{ $result['passed'] ? __('Well done, you passed!') : __('Not quite. Review the lesson and try again.') }}</p>
                @if ($result['points_awarded'] > 0)
                    <span class="pill mt-3 bg-gold-100 text-gold-500"><x-lisan-icon name="star" class="h-3.5 w-3.5" />{{ __('+:count points', ['count' => $result['points_awarded']]) }}</span>
                @endif
            </section>

            <div class="mt-4 space-y-3">
                @foreach ($quiz->questions as $i => $question)
                    @php($r = collect($result['results'])->firstWhere('question_id', $question->id))
                    @continue(! $r)
                    <section class="card p-5">
                        <p @class(['flex items-center gap-1.5 text-xs font-bold', 'text-success' => $r['is_correct'], 'text-danger' => ! $r['is_correct']])>
                            <x-lisan-icon :name="$r['is_correct'] ? 'check' : 'x'" class="h-4 w-4" />{{ $r['is_correct'] ? __('Correct') : __('Not correct') }} · {{ $i + 1 }}
                        </p>
                        <p class="mt-2 font-semibold">{{ $question->tr('prompt') }}</p>
                        @unless ($r['is_correct'])
                            <p class="mt-1 text-sm">{{ collect($question->localizedOptions())->firstWhere('index', $r['correct_index'])['text'] ?? '' }}</p>
                        @endunless
                        @if ($r['explanation'])<p class="mt-1 text-sm text-muted">{{ $r['explanation'] }}</p>@endif
                    </section>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                @unless ($result['passed'])
                    <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="btn {{ $isQuran ? 'btn-quran' : 'btn-pro' }}">{{ __('Try again') }}</a>
                @endunless
                <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="btn btn-secondary">{{ __('Back to lesson') }}</a>
            </div>
        @else
            <form method="POST" action="{{ route('learn.quiz.attempt', [$enrollment, $lesson]) }}" class="mt-6 space-y-5">@csrf
                @foreach ($quiz->questions as $i => $question)
                    <fieldset class="card p-5">
                        <legend class="sr-only">{{ $question->tr('prompt') }}</legend>
                        <p class="text-xs font-semibold text-muted">{{ __('Question :current of :total', ['current' => $i + 1, 'total' => $quiz->questions->count()]) }}</p>
                        <p class="mt-1 font-bold">{{ $question->tr('prompt') }}</p>
                        <div class="mt-3 space-y-2">
                            @foreach ($question->localizedOptions() as $option)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-sand-200 p-3 hover:bg-sand-50 has-[:checked]:border-link has-[:checked]:bg-sand-50">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option['index'] }}" required class="h-4 w-4">
                                    <span>{{ $option['text'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <button class="btn {{ $isQuran ? 'btn-quran' : 'btn-pro' }}"><x-lisan-icon name="check" class="h-4 w-4" />{{ __('Submit answers') }}</button>
            </form>
        @endif
    </div>
</x-layouts.app>
