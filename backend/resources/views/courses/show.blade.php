<x-layouts.app :title="$course->tr('title')">
    @php
        $isQuran = $track->isQuran();
        $otherTitle = app()->getLocale() === 'ar' ? $course->title_en : $course->title_ar;
        $tutors = $course->openCohorts->pluck('tutor')->filter()->unique('id');
        $verifiedTutorIds = app(\App\Services\CredentialService::class)->verifiedAmong($tutors->pluck('id')->all());
    @endphp
    {{-- Course detail (design v5): a band with the course facts beside an arch carrying the Arabic title, then the
         outcomes, syllabus, open cohorts with their tutors and FAQ, with a sticky enrolment card on the side.
         Pro: deep teal band. Quran: calm ivory wash with an emerald arch. --}}
    <section @class(['relative overflow-hidden', 'bg-ink-surface text-white' => ! $isQuran, 'wash-accent' => $isQuran])>
        @unless ($isQuran)<x-star-pattern />@endunless
        <div class="relative mx-auto grid max-w-[1240px] items-center gap-10 px-4 pb-16 pt-10 sm:px-8 lg:grid-cols-12 lg:pb-20 lg:pt-14">
            <div class="flex flex-col gap-5 lg:col-span-7">
                <nav aria-label="{{ __('Breadcrumb') }}" @class(['flex flex-wrap items-center gap-1 text-[14px]', 'text-white/75' => ! $isQuran, 'text-ink2' => $isQuran])>
                    <a href="{{ route('tracks.show', $track) }}" @class(['inline-flex min-h-[44px] items-center underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]', 'text-white/80' => ! $isQuran, 'text-ink2' => $isQuran])>{{ $track->tr('name') }}</a>
                    <x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" />
                    <span @class(['font-medium', 'text-white' => ! $isQuran, 'text-ink' => $isQuran]) aria-current="page">{{ $course->tr('title') }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="btn-gold inline-flex min-h-[30px] items-center rounded-full px-3 text-[13px] font-semibold">{{ $course->level->label() }}</span>
                    @if ($course->cefr_level)<span class="inline-flex min-h-[30px] items-center rounded-full bg-white/15 px-3 text-[13px] font-semibold" data-testid="cefr-level" title="{{ __('Common European Framework of Reference') }}">{{ __('CEFR') }} {{ $course->cefr_level->label() }}</span>@endif
                    @if ($course->audience === 'kids')<x-ui.chip :tone="$isQuran ? 'gold' : 'dark'">{{ __('Kids') }}</x-ui.chip>@endif
                </div>
                <h1 class="text-[38px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[50px]">{{ $course->tr('title') }}</h1>
                <p @class(['max-w-[620px] text-[18px] leading-[1.65]', 'text-white/80' => ! $isQuran, 'text-ink2' => $isQuran])>{{ $course->tr('summary') }}</p>
                <ul @class(['mt-2 grid max-w-[560px] grid-cols-3 gap-3'])>
                    @foreach ([
                        ['calendar', trans_choice(':count week|:count weeks', $course->duration_weeks)],
                        ['book', trans_choice(':count lesson|:count lessons', $course->lessons_count)],
                        ['video', __('1 live class / week')],
                    ] as [$icon, $text])
                        <li @class(['flex flex-col gap-2 rounded-2xl p-3 text-[14px] font-medium', 'bg-white/10 shadow-[inset_0_0_0_1px_rgb(255_255_255/0.14)]' => ! $isQuran, 'bg-card shadow-[inset_0_0_0_1px_var(--line)]' => $isQuran])>
                            <x-ui.icon :name="$icon" @class(['h-5 w-5', 'text-gold' => ! $isQuran, 'text-[var(--accent-ink)]' => $isQuran]) />{{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="hidden lg:col-span-5 lg:block">
                <x-site.arch-art :tone="$isQuran ? 'accent' : 'ink'" :dark="! $isQuran" class="mx-auto w-full max-w-[400px]">
                    <x-logo-star variant="light" class="seal-logo" />
                    <p lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" class="seal-title {{ app()->getLocale() === 'ar' ? '' : 'font-arabic' }}"><bdi>{{ $otherTitle }}</bdi></p>
                    <span class="seal-rule" aria-hidden="true"></span>
                    <p class="seal-text">{{ $track->tr('name') }}</p>
                </x-site.arch-art>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 pt-14 sm:px-8 lg:grid-cols-12">
        <div class="flex min-w-0 flex-col gap-16 lg:col-span-8">
            <section aria-labelledby="outcomes-title">
                <x-site.heading id="outcomes-title" :eyebrow="__('About this course')" :title="__('What you will be able to do')" />
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ($course->outcomes() as $outcome)
                        <li class="card-lift flex gap-3 rounded-[20px] p-5 text-[15px] leading-relaxed"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="check" class="h-4 w-4" /></span><span class="pt-1">{{ $outcome }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-6 max-w-[720px] text-[16px] leading-[1.75] text-ink2">{{ $course->tr('description') }}</p>
                @php($prerequisites = $course->prerequisites()->get())
                @if ($prerequisites->isNotEmpty())
                    {{-- F-113: courses to complete before ordering this one (checked again at checkout). --}}
                    <div class="mt-6 rounded-[20px] bg-gold-t p-5 text-[15px]" data-testid="course-prerequisites">
                        <p class="font-semibold">{{ __('Before you start, complete:') }}</p>
                        <ul class="mt-2 list-disc ps-5">
                            @foreach ($prerequisites as $required)
                                <li><a href="{{ route('courses.show', $required) }}" class="underline">{{ $required->tr('title') }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            <section aria-labelledby="syllabus-title">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <x-site.heading id="syllabus-title" :eyebrow="__('Syllabus')" :title="trans_choice(':count module|:count modules', $course->modules->count())" :highlight="trans_choice(':count lesson|:count lessons', $course->lessons_count)" />
                </div>
                <ol class="mt-8 flex flex-col gap-3" x-data="{ open: 0 }">
                    @foreach ($course->modules as $i => $module)
                        <li class="card-lift overflow-hidden rounded-[22px]">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" x-bind:aria-expanded="open === {{ $i }}" aria-controls="module-{{ $i }}" class="flex min-h-[72px] w-full items-center justify-between gap-4 px-5 py-4 text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--accent)]">
                                <span class="flex items-center gap-4">
                                    <span class="arch-sm frame-gold grid h-11 w-9 flex-none place-items-center bg-[var(--accent-t)] text-[15px] font-semibold text-[var(--accent-ink)] tabular-nums">{{ $i + 1 }}</span>
                                    <span class="text-[16.5px] font-semibold">{{ $module->tr('title') }}</span>
                                </span>
                                <span class="flex flex-none items-center gap-3 text-[13.5px] text-ink2">{{ trans_choice(':count lesson|:count lessons', $module->lessons->count()) }}<span class="grid h-9 w-9 place-items-center rounded-full bg-sunk"><x-ui.icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="open === {{ $i }} ? 'rotate-180' : ''" /></span></span>
                            </button>
                            <ul id="module-{{ $i }}" x-cloak x-show="open === {{ $i }}" x-collapse class="border-t border-line px-5 py-2">
                                @foreach ($module->lessons as $lesson)
                                    <li class="flex items-center justify-between gap-3 border-b border-line py-3 text-[14.5px] last:border-0">
                                        <span class="flex items-center gap-3"><span @class(['grid h-8 w-8 flex-none place-items-center rounded-full', 'bg-gold-t text-gold-x' => $lesson->is_preview, 'bg-sunk text-ink2' => ! $lesson->is_preview])><x-ui.icon :name="$lesson->is_preview ? 'play' : 'lock'" class="h-4 w-4" /></span>{{ $lesson->tr('title') }}</span>
                                        <span class="flex-none text-[13px] text-ink2 tabular-nums">{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="cohorts-title">
                <x-site.heading id="cohorts-title" :eyebrow="__('Cohorts')" :title="__('Learn with a tutor')" :highlight="__('and a small group.')" :lead="__('Each cohort meets once a week for a live class. Pick the one that fits your week in the enrolment card.')" />
                @if ($course->openCohorts->isEmpty())
                    <p class="card-lift mt-8 rounded-[22px] p-6 text-[15px] text-ink2">{{ __('New cohorts will open soon.') }}</p>
                @else
                    <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                        @foreach ($course->openCohorts as $cohort)
                            @php($profile = $cohort->tutor?->tutorProfile)
                            <li class="card-lift flex flex-col gap-4 rounded-[24px] p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[17px] font-semibold">{{ $cohort->name }}</p>
                                        <p class="mt-0.5 text-[13.5px] text-ink2">{{ __('Starts :date', ['date' => $cohort->starts_on->translatedFormat('j M Y')]) }}</p>
                                    </div>
                                    @if (in_array($cohort->id, $enrolledCohortIds))
                                        <x-ui.chip tone="ok" icon="check">{{ __('Enrolled') }}</x-ui.chip>
                                    @else
                                        <x-ui.chip tone="gold">{{ trans_choice(':count seat left|:count seats left', $cohort->seatsLeft()) }}</x-ui.chip>
                                    @endif
                                </div>
                                <p class="flex items-center gap-2 text-[14.5px]"><x-ui.icon name="calendar" class="h-4 w-4 text-[var(--accent-ink)]" />{{ $cohort->scheduleLabel() }}</p>
                                @if ($cohort->tutor)
                                    <div class="mt-auto flex items-center gap-3 border-t border-line pt-4">
                                        <x-ui.avatar :initials="$cohort->tutor->initials()" />
                                        <div class="min-w-0">
                                            <p class="text-[12.5px] text-ink2">{{ __('Tutor') }}</p>
                                            <p class="flex items-center gap-1.5 truncate text-[15px] font-semibold">{{ $cohort->tutor->name }}@if (in_array($cohort->tutor->id, $verifiedTutorIds, true))<span class="inline-flex items-center gap-1 rounded-full bg-[var(--accent-t)] px-2 py-0.5 text-[11.5px] font-semibold text-[var(--accent-ink)]" data-testid="verified-tutor"><x-ui.icon name="check" class="h-3 w-3" aria-hidden="true" />{{ __('Credentials checked') }}</span>@endif</p>
                                            @if ($profile?->tr('headline'))<p class="truncate text-[13px] text-ink2">{{ $profile->tr('headline') }}</p>@endif
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($tutors->contains(fn ($tutor) => $tutor->tutorProfile?->tr('bio')))
                <section aria-labelledby="tutors-title">
                    <x-site.heading id="tutors-title" :eyebrow="__('Tutors')" :title="__('Meet the')" :highlight="__('tutors.')" />
                    <div class="mt-8 flex flex-col gap-4">
                        @foreach ($tutors as $tutor)
                            @continue (! $tutor->tutorProfile?->tr('bio'))
                            <article class="card-lift flex flex-col gap-5 rounded-[24px] p-6 sm:flex-row">
                                <x-ui.avatar :initials="$tutor->initials()" size="l" />
                                <div>
                                    <h3 class="text-[18px] font-semibold">{{ $tutor->name }}</h3>
                                    @if ($tutor->tutorProfile->tr('headline'))<p class="text-[14px] font-medium text-[var(--accent-ink)]">{{ $tutor->tutorProfile->tr('headline') }}</p>@endif
                                    <p class="mt-2 text-[15px] leading-relaxed text-ink2">{{ $tutor->tutorProfile->tr('bio') }}</p>
                                    @if ($tutor->tutorProfile->years_experience)<p class="mt-3 text-[13.5px] text-ink2">{{ trans_choice(':count year of teaching|:count years of teaching', $tutor->tutorProfile->years_experience) }}</p>@endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section aria-labelledby="faq-title">
                <x-site.heading id="faq-title" :eyebrow="__('Questions')" :title="__('Good to')" :highlight="__('know.')" />
                <x-site.faq class="mt-8" :items="array_values(array_filter([
                    [__('What happens each week?'), __('You study the week\'s lessons at your pace, join one live class with your tutor and can message your tutor any time.')],
                    [__('How do I pay?'), __('With mada, Visa, Mastercard or Apple Pay. Each course has one fee, shown before you enroll.')],
                    [__('Do I get an invoice?'), __('Yes. A VAT invoice is issued automatically and stays in your account.')],
                    $isQuran ? [__('Where does the Quran text come from?'), __('From the Tanzil Project (tanzil.net), copied verbatim and never edited.')] : null,
                ]))" />
            </section>
        </div>

        {{-- Enrolment card --}}
        <aside class="order-first lg:order-none lg:col-span-4" id="enroll">
            <div class="card-lift relative z-10 overflow-hidden rounded-[28px] lg:sticky lg:top-28">
                <div class="wash-gold border-b border-line px-6 pb-5 pt-6">
                    <p class="text-[13.5px] font-medium text-ink2">{{ __('Course fee') }}</p>
                    <p class="mt-1 text-[34px] font-semibold leading-[1.1] tabular-nums"><x-money :amount="$course->price" /></p>
                    <p class="mt-1 text-[13px] text-ink2">{{ __('+ 15% VAT · total :total', ['total' => number_format((float) $course->priceWithVat(), 2).' SAR']) }}</p>
                </div>
                <div class="p-6">
                    @if ($course->openCohorts->isEmpty())
                        <h3 class="text-sm font-semibold">{{ __('Choose your cohort') }}</h3>
                        <p class="mt-2 rounded-xl bg-sunk p-3 text-sm text-ink2">{{ __('New cohorts will open soon.') }}</p>
                    @else
                        @php($firstOpenCohortId = $course->openCohorts->first(fn ($c) => ! in_array($c->id, $enrolledCohortIds))?->id)
                        <form method="POST" x-data="{ cohort: {{ $firstOpenCohortId ?? 'null' }} }" @change="if ($event.target.name === 'cohort') cohort = Number($event.target.value)" x-bind:action="'{{ url('/enroll') }}/' + cohort" class="space-y-3">
                            @csrf
                            <fieldset class="space-y-3">
                                <legend class="mb-3 text-sm font-semibold">{{ __('Choose your cohort') }}</legend>
                                @foreach ($course->openCohorts as $cohort)
                                    @php($enrolled = in_array($cohort->id, $enrolledCohortIds))
                                    @php($cohortDetails = ($enrolled ? __('Enrolled').' · ' : '').__('Starts :date', ['date' => $cohort->starts_on->translatedFormat('j M Y')]).' · '.$cohort->scheduleLabel().' · '.($enrolled ? '' : trans_choice(':count seat left|:count seats left', $cohort->seatsLeft())).($cohort->tutor ? ' · '.$cohort->tutor->name : ''))
                                    <x-ui.radio-option name="cohort" :value="$cohort->id" :label="$cohort->name" :sublabel="trim($cohortDetails, ' ·')" :checked="$cohort->id === $firstOpenCohortId" :disabled="$enrolled || ! $cohort->isEnrollable()"><x-slot:mark>@if ($cohort->tutor)<x-ui.avatar :initials="$cohort->tutor->initials()" size="s" />@endif</x-slot:mark></x-ui.radio-option>
                                @endforeach
                            </fieldset>

                            @auth
                                <button type="submit" x-bind:disabled="!cohort" class="btn-gold flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Enroll now') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></button>
                            @else
                                <a href="{{ route('register', ['track' => $track->code]) }}" class="btn-gold flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold no-underline">{{ __('Create an account to enroll') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
                                <p class="text-center text-[13.5px] text-ink2">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Log in') }}</a></p>
                            @endauth
                        </form>
                    @endif

                    <ul class="mt-6 space-y-3 border-t border-line pt-5 text-[14px] text-ink2">
                        <li class="flex items-center gap-3"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="video" class="h-4 w-4" /></span>{{ __('Weekly live class with your tutor') }}</li>
                        <li class="flex items-center gap-3"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="chat" class="h-4 w-4" /></span>{{ __('Direct chat with your tutor') }}</li>
                        <li class="flex items-center gap-3"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="receipt" class="h-4 w-4" /></span>{{ __('VAT invoice issued automatically') }}</li>
                        <li class="flex items-center gap-3"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="shield" class="h-4 w-4" /></span>{{ $usesAlinmaGateway ? __('Secure payment via Alinma Pay') : __('Secure online payment') }}</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
</x-layouts.app>
