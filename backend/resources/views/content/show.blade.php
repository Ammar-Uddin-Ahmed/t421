<x-layouts.app :title="$item['title']">
    {{-- Published religious content (board tooling): the text exactly as approved, its source and attribution, the
         scholars who approved this version with dates, the change log, and a way to report an error (F-039, F-066). --}}
    <div class="mx-auto max-w-[860px] px-4 py-10 sm:px-8">
        @if ($item['is_demo'])
            <p class="mb-4 inline-flex rounded-full bg-gold-t px-3 py-1 text-[13px] font-semibold text-gold-x">{{ __('DEMO content for testing, not for learning') }}</p>
        @endif
        <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]" dir="auto">{{ $item['title'] }}</h1>

        @if (session('status'))
            <p class="mt-5 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status">{{ session('status') }}</p>
        @endif

        <article class="card-lift mt-6 rounded-[28px] px-6 py-8 sm:px-10">
            <div class="whitespace-pre-line text-[17px] leading-[1.8]" dir="auto">{{ $item['text'] }}</div>
        </article>

        @if ($item['explanation'] ?? null)
            <section class="mt-6 rounded-2xl border border-line p-5" data-testid="content-explanation">
                <h2 class="text-[15px] font-semibold">{{ __('Explanation') }}</h2>
                <div class="mt-2 whitespace-pre-line text-[15.5px] leading-[1.8]" dir="auto">{{ $item['explanation'] }}</div>
                @if ($item['lessons'] ?? [])
                    <h3 class="mt-4 text-[14.5px] font-semibold">{{ __('Lessons from this hadith') }}</h3>
                    <ul class="mt-1 list-disc space-y-1 ps-5 text-[15px] leading-[1.7]">
                        @foreach ($item['lessons'] as $lesson)
                            <li dir="auto">{{ $lesson }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="{{ __('About this content') }}">
            @if ($item['source'])
                <div class="rounded-2xl border border-line p-5">
                    <h2 class="text-[15px] font-semibold">{{ __('Source') }}</h2>
                    <p class="mt-1 text-[14.5px]" dir="auto">{{ $item['source']['name'] }} @if ($item['source']['edition']) · {{ $item['source']['edition'] }} @endif @if ($item['source']['reference']) · {{ $item['source']['reference'] }} @endif</p>
                    <p class="mt-1 text-[13.5px] text-ink2" dir="auto">{{ $item['source']['attribution'] }}</p>
                    @if ($item['hadith'])<p class="mt-2 text-[14px]">{{ __('Grade') }}: <bdi><strong>{{ $item['hadith']['grade'] }}</strong> ({{ $item['hadith']['grading_authority'] }})</bdi></p>@endif
                    @if ($item['reference_detail'] ?? null)
                        <details class="mt-2 text-[13.5px]">
                            <summary class="cursor-pointer text-ink2">{{ __('References') }}</summary>
                            <p class="mt-1 whitespace-pre-line" dir="auto">{{ $item['reference_detail'] }}</p>
                        </details>
                    @endif
                    @if ($item['source_url'] ?? null)
                        <p class="mt-2 text-[13.5px]"><a class="underline" href="{{ $item['source_url'] }}" target="_blank" rel="noopener">{{ __('View on HadeethEnc.com') }}</a></p>
                    @endif
                </div>
            @endif
            <div class="rounded-2xl border border-line p-5">
                <h2 class="text-[15px] font-semibold">{{ __('Reviewed by') }}</h2>
                <ul class="mt-1 space-y-1 text-[14.5px]">
                    @foreach ($item['reviewed_by'] as $reviewer)
                        <li data-testid="content-reviewer">
                            {{ $reviewer['name'] ?? __('A verified scholar') }} @if ($reviewer['school'])({{ __(ucfirst($reviewer['school'])) }})@endif · <time>{{ $reviewer['date'] }}</time>
                            @if ($reviewer['qualifications'])<span class="block text-[13.5px] text-ink2">{{ $reviewer['qualifications'] }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <details class="mt-6 rounded-2xl border border-line p-5">
            <summary class="cursor-pointer text-[15px] font-semibold">{{ __('Change log') }}</summary>
            <ol class="mt-2 space-y-1 text-[14px] text-ink2">
                @foreach ($item['changes'] as $change)
                    <li>{{ __('Version :n', ['n' => $change['version']]) }} · {{ $change['date'] }} · {{ $change['note'] }}</li>
                @endforeach
            </ol>
        </details>

        @auth
            <form method="POST" action="{{ route('content.report', $item['id']) }}" class="mt-6 space-y-3 rounded-2xl border border-line p-5">
                @csrf
                <h2 class="text-[15px] font-semibold">{{ __('Report an error') }}</h2>
                <label for="category" class="block text-[14px] font-semibold">{{ __('What kind of error?') }}</label>
                <select id="category" name="category" class="min-h-[44px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]">
                    <option value="wording">{{ __('Wording or spelling') }}</option>
                    <option value="source">{{ __('Source or reference') }}</option>
                    <option value="translation">{{ __('Translation') }}</option>
                    <option value="grading">{{ __('Hadith grade') }}</option>
                    <option value="other">{{ __('Something else') }}</option>
                </select>
                <label for="note" class="block text-[14px] font-semibold">{{ __('What is wrong?') }}</label>
                <textarea id="note" name="note" required minlength="10" maxlength="2000" rows="3" class="w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]"></textarea>
                @error('note')<p class="text-[13.5px] text-bad">{{ $message }}</p>@enderror
                <button type="submit" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-5 text-[14px] font-semibold">{{ __('Send the report') }}</button>
            </form>
        @endauth
    </div>
</x-layouts.app>
