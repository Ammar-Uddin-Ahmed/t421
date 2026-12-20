@props(['questions'])

{{-- Practice questions of a published AI draft. Answers are checked on the page: nothing is sent, scored or saved. --}}
<section class="card-lift rounded-[24px] px-6 py-6 sm:px-8 sm:py-7" aria-labelledby="quiz-heading" data-testid="content-quiz"
         x-data="{ answers: @js(array_column($questions, 'answer')), picked: {},
                   get done() { return Object.keys(this.picked).length },
                   get right() { return Object.entries(this.picked).filter(([q, o]) => this.answers[q] === o).length },
                   pick(q, o) { if (this.picked[q] === undefined) this.picked[q] = o } }">
    <h2 id="quiz-heading" class="text-[18px] font-semibold">{{ __('Test yourself') }}</h2>
    <p class="mt-1 text-[14px] text-ink2">{{ __('For practice only. Your answers are not saved.') }}</p>

    <ol class="mt-5 space-y-7">
        @foreach ($questions as $q => $question)
            <li data-testid="content-quiz-question">
                <fieldset>
                    <legend class="text-[16px] font-semibold leading-[1.6]" dir="auto">{{ $q + 1 }}. {{ $question['question'] }}</legend>
                    <div class="mt-3 space-y-2">
                        @foreach ($question['options'] as $o => $option)
                            <button type="button" x-on:click="pick({{ $q }}, {{ $o }})" x-bind:aria-disabled="picked[{{ $q }}] !== undefined"
                                    class="flex min-h-[48px] w-full items-center gap-3 rounded-2xl border border-line px-4 py-2.5 text-start text-[15px] leading-relaxed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                                    x-bind:class="picked[{{ $q }}] === undefined ? 'hover:border-[var(--accent)]' : (answers[{{ $q }}] === {{ $o }} ? 'bg-ok-t font-semibold text-ok' : (picked[{{ $q }}] === {{ $o }} ? 'bg-bad-t font-semibold text-bad' : 'text-ink2'))">
                                <span class="flex-1" dir="auto">{{ $option }}</span>
                                <span x-cloak x-show="picked[{{ $q }}] !== undefined && answers[{{ $q }}] === {{ $o }}"><x-ui.icon name="check" class="h-4 w-4" /><span class="sr-only">{{ __('Correct answer') }}</span></span>
                                <span x-cloak x-show="picked[{{ $q }}] === {{ $o }} && answers[{{ $q }}] !== {{ $o }}"><x-ui.icon name="x" class="h-4 w-4" /><span class="sr-only">{{ __('Your answer') }}</span></span>
                            </button>
                        @endforeach
                    </div>
                </fieldset>
                <div aria-live="polite">
                    <div x-cloak x-show="picked[{{ $q }}] !== undefined" class="mt-3 text-[14.5px] leading-[1.7]">
                        <p class="font-semibold" x-bind:class="picked[{{ $q }}] === answers[{{ $q }}] ? 'text-ok' : 'text-bad'"
                           x-text="picked[{{ $q }}] === answers[{{ $q }}] ? @js(__('Correct')) : @js(__('Not quite'))"></p>
                        @if ($question['explanation'])<p class="text-ink2" dir="auto">{{ $question['explanation'] }}</p>@endif
                    </div>
                </div>
            </li>
        @endforeach
    </ol>

    <div x-cloak x-show="done === answers.length" class="mt-7 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[var(--accent-t)] px-5 py-4" role="status">
        <p class="text-[15.5px] font-semibold">{{ __('Correct answers') }}: <bdi x-text="right + ' / ' + answers.length"></bdi></p>
        <button type="button" x-on:click="picked = {}" class="inline-flex min-h-[44px] items-center gap-2 text-[14.5px] font-semibold text-[var(--accent-ink)]"><x-ui.icon name="refresh" class="h-4 w-4" />{{ __('Try again') }}</button>
    </div>
</section>
