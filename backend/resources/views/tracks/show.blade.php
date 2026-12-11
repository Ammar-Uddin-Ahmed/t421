<x-layouts.app :title="$track->tr('name')">
    @php
        $isQuran = $track->isQuran();
        $otherName = app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar;
        $nextCohort = $courses->flatMap->openCohorts->sortBy('starts_on')->first();
        $hasFilters = request()->filled('level') || request()->filled('audience') || request()->filled('dialect') || request()->filled('cefr');
        $selectClasses = 'min-h-[48px] w-full rounded-full border-0 bg-card ps-5 pe-10 text-[14.5px] font-medium text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper sm:w-auto';
        $stats = [
            ['book', trans_choice(':count course|:count courses', $courseCount), $track->tr('name')],
            ['calendar', $nextCohort ? $nextCohort->starts_on->translatedFormat('j M') : __('Soon'), $nextCohort ? __('Next cohort starts') : __('New cohorts soon')],
            ['video', __('Weekly'), __('Live class with your tutor')],
            $isQuran ? ['shield-check', __('Parent controls'), __('Consent and progress')] : ['receipt', __('VAT invoice'), __('Issued automatically')],
        ];
    @endphp
    {{-- Course catalogue (design v5). Pro: deep teal band with an arch beside the heading. Quran: calm, centred ivory hero.
         A floating stats strip overlaps the band; the filter bar keeps the level / audience query parameters. --}}
    @if ($isQuran)
        <section class="relative overflow-hidden">
            <div class="mx-auto max-w-[1240px] px-4 pb-24 pt-14 text-center sm:px-8 lg:pt-20">
                <p class="ornament mx-auto text-[13px] font-semibold uppercase tracking-[0.14em]">{{ __('Courses') }}</p>
                <p lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" class="mt-5 text-[20px] font-medium text-[var(--accent-ink)] {{ app()->getLocale() === 'ar' ? '' : 'font-arabic' }}"><bdi>{{ $otherName }}</bdi></p>
                <h1 class="mx-auto mt-2 max-w-[900px] text-[40px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[54px] lg:text-[62px]">{{ $track->tr('name') }}</h1>
                <p class="mx-auto mt-4 max-w-[720px] text-[22px] font-medium leading-snug riwaq-hl">{{ $track->tr('tagline') }}</p>
                <p class="mx-auto mt-4 max-w-[640px] text-[17px] leading-[1.7] text-ink2">{{ $track->tr('description') }}</p>
                <div class="mx-auto mt-10 flex max-w-[560px] items-end justify-center gap-4" aria-hidden="true">
                    <span class="arch-sm frame-gold h-16 w-12 bg-[var(--accent-t)]"></span>
                    <span class="arch frame-gold relative h-28 w-20 overflow-hidden bg-[var(--accent)]"><x-star-pattern /></span>
                    <span class="arch-sm frame-gold h-16 w-12 bg-gold-t"></span>
                </div>
            </div>
        </section>
    @else
        <section class="relative overflow-hidden bg-ink-surface text-white">
            <x-star-pattern />
            <div class="relative mx-auto grid max-w-[1240px] items-center gap-10 px-4 pb-32 pt-14 sm:px-8 lg:grid-cols-12 lg:pb-36 lg:pt-20">
                <div class="flex flex-col gap-5 lg:col-span-8">
                    <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Courses') }}</p>
                    <h1 class="text-[40px] font-semibold leading-[1.06] tracking-[-0.03em] sm:text-[54px] lg:text-[62px]">{{ $track->tr('name') }}<br><span class="text-gold">{{ $track->tr('tagline') }}</span></h1>
                    <p class="max-w-[620px] text-[17px] leading-[1.7] text-white/80">{{ $track->tr('description') }}</p>
                </div>
                <div class="hidden lg:col-span-4 lg:block">
                    <x-site.arch-art tone="ink" dark class="mx-auto w-full max-w-[340px]">
                        <x-logo-star variant="light" class="seal-logo" />
                        <p lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" class="seal-title {{ app()->getLocale() === 'ar' ? '' : 'font-arabic' }}"><bdi>{{ $otherName }}</bdi></p>
                        <span class="seal-rule" aria-hidden="true"></span>
                    </x-site.arch-art>
                </div>
            </div>
        </section>
    @endif

    <div @class(['relative mx-auto max-w-[1240px] px-4 sm:px-8', '-mt-16' => ! $isQuran, '-mt-12' => $isQuran])>
        <x-site.stat-strip :stats="$stats" />
    </div>

    <section id="catalog" class="mx-auto max-w-[1240px] scroll-mt-28 px-4 pt-16 sm:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <x-site.heading :eyebrow="__('Catalogue')" :title="trans_choice(':count course|:count courses', $courses->count())" :highlight="$hasFilters ? __('match your filters.') : __('open for enrolment.')" />
            <form method="GET" action="{{ route('tracks.show', $track) }}#catalog" class="card-lift flex flex-col gap-3 rounded-[24px] p-3 sm:flex-row sm:items-center sm:rounded-full sm:p-2">
                <span class="flex items-center gap-2 px-3 text-[13.5px] font-semibold text-ink2"><x-ui.icon name="filter" class="h-4 w-4 text-[var(--accent-ink)]" />{{ __('Filter') }}</span>
                <span class="relative">
                    <select name="level" aria-label="{{ __('All levels') }}" onchange="this.form.submit()" class="appearance-none {{ $selectClasses }}">
                        <option value="">{{ __('All levels') }}</option>
                        @foreach (\App\Enums\CourseLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected(request('level') === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                    <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink2" />
                </span>
                <span class="relative">
                    <select name="audience" aria-label="{{ __('All audiences') }}" onchange="this.form.submit()" class="appearance-none {{ $selectClasses }}">
                        <option value="">{{ __('All audiences') }}</option>
                        <option value="adults" @selected(request('audience') === 'adults')>{{ __('Adults') }}</option>
                        <option value="kids" @selected(request('audience') === 'kids')>{{ __('Kids') }}</option>
                        <option value="all" @selected(request('audience') === 'all')>{{ __('Everyone') }}</option>
                    </select>
                    <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink2" />
                </span>
                @if ($dialects->isNotEmpty())
                    {{-- F-030, F-031, F-032: Arabic variety (MSA beside the spoken dialects) and CEFR level. --}}
                    <span class="relative">
                        <select name="dialect" aria-label="{{ __('All varieties') }}" data-testid="variety-filter" onchange="this.form.submit()" class="appearance-none {{ $selectClasses }}">
                            <option value="">{{ __('All varieties') }}</option>
                            @foreach ($dialects as $dialect)
                                <option value="{{ $dialect->code }}" @selected(request('dialect') === $dialect->code)>{{ $dialect->tr('name') }}</option>
                            @endforeach
                        </select>
                        <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink2" />
                    </span>
                    <span class="relative">
                        <select name="cefr" aria-label="{{ __('All CEFR levels') }}" data-testid="cefr-filter" onchange="this.form.submit()" class="appearance-none {{ $selectClasses }}">
                            <option value="">{{ __('All CEFR levels') }}</option>
                            @foreach (\App\Enums\CefrLevel::cases() as $cefr)
                                <option value="{{ $cefr->value }}" @selected(request('cefr') === $cefr->value)>{{ $cefr->label() }}</option>
                            @endforeach
                        </select>
                        <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink2" />
                    </span>
                @endif
                <noscript><button type="submit" class="btn-gold min-h-[48px] rounded-full px-5 text-[14.5px] font-semibold">{{ __('Apply') }}</button></noscript>
                @if ($hasFilters)
                    <a href="{{ route('tracks.show', $track) }}#catalog" class="inline-flex min-h-[48px] items-center justify-center gap-1.5 rounded-full px-4 text-[14px] font-semibold text-[var(--accent-ink)] no-underline hover:bg-sunk"><x-ui.icon name="x" class="h-4 w-4" />{{ __('Clear filters') }}</a>
                @endif
            </form>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($courses as $course)
                <x-course-card :course="$course" />
            @empty
                <div class="card-lift col-span-full flex flex-col items-center gap-4 rounded-[28px] px-6 py-14 text-center">
                    <span class="arch-sm frame-gold grid h-20 w-16 place-items-center bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="search" class="h-6 w-6" /></span>
                    <p class="text-[17px] font-semibold">{{ __('No courses match these filters yet.') }}</p>
                    @if ($hasFilters)<a href="{{ route('tracks.show', $track) }}#catalog" class="btn-outline inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold no-underline">{{ __('Clear filters') }}</a>@endif
                </div>
            @endforelse
        </div>
    </section>

    @if (! $isSplit)
        {{-- Combined site only: on the split sites the other track lives on the sister website (linked in the footer). --}}
        <section class="mx-auto mt-20 max-w-[1240px] px-4 sm:px-8">
            <div class="wash-gold frame-gold flex flex-col items-start justify-between gap-6 rounded-[32px] p-8 md:flex-row md:items-center md:p-12">
                <div>
                    <h2 class="text-[24px] font-semibold tracking-[-0.02em] md:text-[30px]">{{ $isQuran ? __('Looking for Arabic for work instead?') : __('Want to understand the Quran too?') }}</h2>
                    <p class="mt-2 text-[15.5px] text-ink2">{{ __('Our two tracks are completely separate, so you can follow both at your own pace.') }}</p>
                </div>
                <a href="{{ route('tracks.show', $isQuran ? 'professionals' : 'quran') }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ $isQuran ? __('Explore Lisan Pro') : __('Explore Lisan Quran') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
            </div>
        </section>
    @else
        @guest
            <section class="mx-auto mt-20 max-w-[1240px] px-4 sm:px-8">
                <div class="wash-gold frame-gold flex flex-col items-start justify-between gap-6 rounded-[32px] p-8 md:flex-row md:items-center md:p-12">
                    <div>
                        <h2 class="text-[24px] font-semibold tracking-[-0.02em] md:text-[30px]">{{ __('Your first live class could be') }} <span class="riwaq-hl">{{ __('this week.') }}</span></h2>
                        <p class="mt-2 text-[15.5px] text-ink2">{{ __('Create an account, pick a course and reserve your seat in the next cohort.') }}</p>
                    </div>
                    <a href="{{ route('register', ['track' => $track->code]) }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Get started') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
                </div>
            </section>
        @endguest
    @endif
</x-layouts.app>
