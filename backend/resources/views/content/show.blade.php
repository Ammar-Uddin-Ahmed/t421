<x-layouts.app :title="$item['title']">
    {{-- Published religious content (board tooling): the text exactly as approved, its source and attribution, the
         scholars who approved this version with dates, the change log, and a way to report an error (F-039, F-066).
         One centred reading column: header, quote card, explanation and lessons, source and reviewers, change log, report form. --}}
    <div class="mx-auto max-w-[800px] px-4 pb-20 pt-10 sm:px-8">
        <header class="text-center">
            @if ($item['is_demo'])
                <p class="mb-4 inline-flex rounded-full bg-gold-t px-3 py-1 text-[13px] font-semibold text-gold-x">{{ __('DEMO content for testing, not for learning') }}</p>
            @endif
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.14em] text-[var(--accent-ink)]" data-testid="content-eyebrow">{{ $areaLabel }}</p>
            <h1 class="mx-auto mt-2 max-w-[680px] text-[30px] font-semibold leading-[1.15] tracking-[-0.025em] sm:text-[34px]" dir="auto">{{ $item['title'] }}</h1>
        </header>

        @if (session('status'))
            <p class="mt-6 flex items-start gap-2 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status"><x-ui.icon name="check" class="mt-0.5 h-4 w-4 flex-none" />{{ session('status') }}</p>
        @endif

        <div class="mt-8 space-y-6">
            @if ($item['scenes'])
                <x-content.story :scenes="$item['scenes']" :illustrations="$item['illustrations']" :questions="$item['quiz']" />
            @else
            {{-- The text exactly as approved. --}}
            <article class="card-lift relative overflow-hidden rounded-[24px] border-s-4 border-s-[var(--accent)] px-6 py-7 sm:px-10 sm:py-9">
                <x-ui.icon name="quote" class="h-7 w-7 text-[var(--accent)] opacity-70" />
                <div class="mt-3 whitespace-pre-line text-[18px] leading-[1.85] text-ink sm:text-[19px]" dir="auto">{{ $item['text'] }}</div>
                @if ($item['credit'] ?? null)<p class="mt-4 text-[13px] text-ink2">{{ $item['credit'] }}</p>@endif
            </article>
            @endif

            @if ($item['explanation'] ?? null)
                <section class="card-lift rounded-[24px] px-6 py-6 sm:px-8 sm:py-7" aria-labelledby="explanation-heading" data-testid="content-explanation">
                    <h2 id="explanation-heading" class="text-[18px] font-semibold">{{ __('Explanation') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-[15.5px] leading-[1.8] text-ink" dir="auto">{{ $item['explanation'] }}</div>
                    @if ($item['lessons'] ?? [])
                        <div class="mt-6 rounded-2xl bg-[var(--accent-t)] px-5 py-5">
                            <h3 class="text-[15.5px] font-semibold">{{ __('Lessons from this hadith') }}</h3>
                            <ul class="mt-3 space-y-2.5 text-[15px] leading-[1.7]">
                                @foreach ($item['lessons'] as $lesson)
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-[3px] grid h-5 w-5 flex-none place-items-center rounded-full bg-[var(--accent)] text-white"><x-ui.icon name="check" class="h-3 w-3" /></span>
                                        <span dir="auto">{{ $lesson }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @endif

            @if ($item['quiz'] && ! $item['scenes'])<x-content.practice-quiz :questions="$item['quiz']" />@endif

            <section class="grid gap-6 md:grid-cols-2 md:items-start" aria-label="{{ __('About this content') }}">
                @if ($item['source'])
                    <div class="card-lift rounded-[24px] p-6">
                        <h2 class="flex items-center gap-2.5 text-[16px] font-semibold">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="book" class="h-4 w-4" /></span>
                            {{ __('Source') }}
                        </h2>
                        <dl class="mt-4 space-y-2 text-[14.5px]">
                            <div><dt class="sr-only">{{ __('Source') }}</dt><dd class="font-semibold text-ink" dir="auto">{{ $item['source']['name'] }}</dd></div>
                            @if ($item['source']['edition'])<div><dt class="sr-only">{{ __('Edition') }}</dt><dd class="text-ink2" dir="auto">{{ $item['source']['edition'] }}</dd></div>@endif
                            @if ($item['source']['reference'])<div><dt class="sr-only">{{ __('Reference') }}</dt><dd class="text-ink2" dir="auto">{{ $item['source']['reference'] }}</dd></div>@endif
                            @if ($item['hadith'])
                                <div class="pt-1">
                                    <div class="flex items-center gap-2">
                                        <dt class="text-ink2">{{ __('Grade') }}:</dt>
                                        <dd><span class="inline-flex rounded-full bg-ok-t px-2.5 py-0.5 text-[13px] font-semibold text-ok"><bdi>{{ $item['hadith']['grade'] }}</bdi></span></dd>
                                    </div>
                                    @if ($item['hadith']['grading_authority'])<dd class="mt-1 text-[13.5px] text-ink2"><bdi>{{ $item['hadith']['grading_authority'] }}</bdi></dd>@endif
                                </div>
                            @endif
                        </dl>
                        <p class="mt-3 text-[13.5px] leading-relaxed text-ink2" dir="auto">{{ $item['source']['attribution'] }}</p>
                        @if ($item['reference_detail'] ?? null)
                            <details class="group mt-4 rounded-xl border border-line">
                                <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 px-4 text-[14px] font-semibold [&::-webkit-details-marker]:hidden">
                                    {{ __('References') }}
                                    <x-ui.icon name="chevron-down" class="h-4 w-4 text-ink2 transition-transform group-open:rotate-180" />
                                </summary>
                                <p class="whitespace-pre-line border-t border-line px-4 py-3 text-[13.5px] leading-[1.8]" dir="auto">{{ $item['reference_detail'] }}</p>
                            </details>
                        @endif
                        @if ($item['source_url'] ?? null)
                            <p class="mt-4 text-[14px]">
                                <a class="inline-flex min-h-[40px] items-center gap-1.5 font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline" href="{{ $item['source_url'] }}" target="_blank" rel="noopener">
                                    {{ __('View on HadeethEnc.com') }}<x-ui.icon name="external" class="h-4 w-4" /><span class="sr-only">({{ __('opens in a new tab') }})</span>
                                </a>
                            </p>
                        @endif
                    </div>
                @elseif ($item['references'])
                    <div class="card-lift rounded-[24px] p-6" data-testid="content-references">
                        <h2 class="flex items-center gap-2.5 text-[16px] font-semibold">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="book" class="h-4 w-4" /></span>
                            {{ __('Source') }}
                        </h2>
                        <ol class="mt-4 space-y-4 text-[14.5px]">
                            @foreach ($item['references'] as $n => $reference)
                                <li>
                                    <p class="font-semibold text-ink" dir="auto">
                                        @if (count($item['references']) > 1)<bdi>[{{ $n + 1 }}]</bdi> @endif
                                        @if ($reference['content_item_id'])<a class="text-[var(--accent-ink)] underline-offset-4 hover:underline" href="{{ route('content.show', $reference['content_item_id']) }}">{{ $reference['title'] }}</a>@else{{ $reference['title'] }}@endif
                                    </p>
                                    @if ($reference['source'] || $reference['reference'])<p class="mt-1 text-ink2" dir="auto">{{ implode(' · ', array_filter([$reference['source'], $reference['reference']])) }}</p>@endif
                                    @if ($reference['grade'])<p class="mt-1 text-ink2">{{ __('Grade') }}: <bdi>{{ $reference['grade'] }}</bdi></p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                <div @class(['card-lift rounded-[24px] p-6', 'md:col-span-2' => ! $item['source'] && ! $item['references']])>
                    <h2 class="flex items-center gap-2.5 text-[16px] font-semibold">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="shield-check" class="h-4 w-4" /></span>
                        {{ __('Reviewed by') }}
                    </h2>
                    <ul class="mt-4 divide-y divide-line text-[14.5px]">
                        @foreach ($item['reviewed_by'] as $reviewer)
                            <li class="flex items-start gap-2.5 py-3 first:pt-0 last:pb-0" data-testid="content-reviewer">
                                <x-ui.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-[var(--accent)]" />
                                <span>
                                    {{ $reviewer['name'] ?? __('A verified scholar') }} @if ($reviewer['school'])({{ __(ucfirst($reviewer['school'])) }})@endif · <time class="text-ink2">{{ $reviewer['date'] }}</time>
                                    @if ($reviewer['qualifications'])<span class="block text-[13.5px] text-ink2">{{ $reviewer['qualifications'] }}</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <details class="card-lift group rounded-[20px]">
                <summary class="flex min-h-[56px] cursor-pointer list-none items-center gap-3 px-6 text-[15.5px] font-semibold [&::-webkit-details-marker]:hidden">
                    <x-ui.icon name="chevron" class="h-4 w-4 text-ink2 transition-transform group-open:rotate-90 rtl:group-open:-rotate-90" />
                    <span class="flex-1">{{ __('Change log') }}</span>
                    <x-ui.icon name="chevron-down" class="h-4 w-4 text-ink2 transition-transform group-open:rotate-180" />
                </summary>
                <ol class="space-y-1.5 border-t border-line px-6 py-4 text-[14px] text-ink2">
                    @foreach ($item['changes'] as $change)
                        <li>{{ __('Version :n', ['n' => $change['version']]) }} · {{ $change['date'] }} · {{ $change['note'] }}</li>
                    @endforeach
                </ol>
            </details>

            @auth
                <form method="POST" action="{{ route('content.report', $item['id']) }}" class="card-lift rounded-[24px] px-6 py-6 sm:px-8 sm:py-7" aria-labelledby="report-heading">
                    @csrf
                    <h2 id="report-heading" class="flex items-center gap-2.5 text-[18px] font-semibold">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-gold-t text-gold-x"><x-ui.icon name="alert" class="h-4 w-4" /></span>
                        {{ __('Report an error') }}
                    </h2>
                    <div class="mt-5 space-y-5">
                        <div>
                            <label for="category" class="block text-[14px] font-semibold">{{ __('What kind of error?') }}</label>
                            <div class="relative mt-2">
                                <select id="category" name="category" class="min-h-[48px] w-full appearance-none rounded-2xl border-0 bg-card ps-4 pe-10 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)] focus:outline-none focus:shadow-[inset_0_0_0_2px_var(--accent)]">
                                    @foreach (['wording' => __('Wording or spelling'), 'source' => __('Source or reference'), 'translation' => __('Translation'), 'grading' => __('Hadith grade'), 'other' => __('Something else')] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink2" />
                            </div>
                            @error('category')<p class="mt-1.5 text-[13.5px] text-bad">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="note" class="block text-[14px] font-semibold">{{ __('What is wrong?') }}</label>
                            <textarea id="note" name="note" required minlength="10" maxlength="2000" rows="4" @error('note') aria-invalid="true" aria-describedby="note-error" @enderror
                                      class="mt-2 w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] leading-relaxed shadow-[inset_0_0_0_1.5px_var(--line2)] focus:outline-none focus:shadow-[inset_0_0_0_2px_var(--accent)]">{{ old('note') }}</textarea>
                            @error('note')<p id="note-error" class="mt-1.5 text-[13.5px] text-bad">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn-accent inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Send the report') }}<x-ui.icon name="send" class="h-4 w-4" /></button>
                    </div>
                </form>
            @endauth
        </div>
    </div>
</x-layouts.app>
