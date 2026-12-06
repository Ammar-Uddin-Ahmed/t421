<x-layouts.app :title="$course->tr('title')">
    @php($isQuran = $track->isQuran())
    <div class="mx-auto max-w-[1200px] px-4 pt-6 sm:px-8">
        <x-ui.hero-panel :tone="$isQuran ? 'em' : 'teal'" gradient class="rounded-[32px]">
            <div class="px-6 py-10 sm:px-12 sm:py-12">
                <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1 text-sm text-white/85">
                    <a href="{{ route('tracks.show', $track) }}" class="inline-flex min-h-[44px] items-center text-white/85 underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ $track->tr('name') }}</a>
                    <x-ui.icon name="chevron" class="h-4 w-4" />
                    <span class="font-medium text-white" aria-current="page">{{ $course->tr('title') }}</span>
                </nav>
                <div class="mt-2 max-w-3xl">
                    <p class="text-xl font-medium text-white/85"><bdi>{{ app()->getLocale() === 'ar' ? $course->title_en : $course->title_ar }}</bdi></p>
                    <h1 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[44px]">{{ $course->tr('title') }}</h1>
                    <p class="mt-3 text-lg text-white/90">{{ $course->tr('summary') }}</p>
                    <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/90">
                        <li class="flex items-center gap-1.5"><x-ui.icon name="star" class="h-4 w-4" />{{ $course->level->label() }}</li>
                        <li class="flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-4 w-4" />{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</li>
                        <li class="flex items-center gap-1.5"><x-ui.icon name="book" class="h-4 w-4" />{{ trans_choice(':count lesson|:count lessons', $course->lessons_count) }}</li>
                        <li class="flex items-center gap-1.5"><x-ui.icon name="video" class="h-4 w-4" />{{ __('1 live class / week') }}</li>
                    </ul>
                </div>
            </div>
        </x-ui.hero-panel>
    </div>

    <div class="mx-auto grid max-w-[1200px] gap-8 px-4 py-10 sm:px-8 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <x-ui.card class="p-6">
                <h2 class="text-[22px] font-semibold leading-[1.25]">{{ __('What you will be able to do') }}</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($course->outcomes() as $outcome)
                        <li class="flex gap-2.5 text-[15px]"><span @class(['mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full', 'bg-em-t text-em-x' => $isQuran, 'bg-teal-t text-teal-x' => ! $isQuran])><x-ui.icon name="check" class="h-3.5 w-3.5" /></span>{{ $outcome }}</li>
                    @endforeach
                </ul>
                <p class="mt-6 text-[15px] leading-[1.6] text-ink2">{{ $course->tr('description') }}</p>
            </x-ui.card>

            <section>
                <h2 class="text-[22px] font-semibold leading-[1.25]">{{ __('Syllabus') }}</h2>
                <div class="mt-4 space-y-3" x-data="{ open: 0 }">
                    @foreach ($course->modules as $i => $module)
                        <x-ui.card class="overflow-hidden !p-0">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" x-bind:aria-expanded="open === {{ $i }}" aria-controls="module-{{ $i }}" class="flex min-h-[60px] w-full items-center justify-between gap-4 p-4 text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal">
                                <span class="flex items-center gap-3">
                                    <span @class(['flex h-8 w-8 items-center justify-center rounded-lg text-sm font-semibold', 'bg-em-t text-em-x' => $isQuran, 'bg-teal-t text-teal-x' => ! $isQuran])>{{ $i + 1 }}</span>
                                    <span class="font-semibold">{{ $module->tr('title') }}</span>
                                </span>
                                <span class="flex items-center gap-2 text-[13px] text-ink2">{{ trans_choice(':count lesson|:count lessons', $module->lessons->count()) }}<x-ui.icon name="chevron" class="h-4 w-4 transition" x-bind:class="open === {{ $i }} ? 'rotate-90' : ''" /></span>
                            </button>
                            <ul id="module-{{ $i }}" x-cloak x-show="open === {{ $i }}" x-collapse class="border-t border-line bg-sunk px-4 py-2">
                                @foreach ($module->lessons as $lesson)
                                    <li class="flex items-center justify-between gap-3 py-2 text-[14px]">
                                        <span class="flex items-center gap-2"><x-ui.icon :name="$lesson->is_preview ? 'play' : 'lock'" class="h-4 w-4 text-ink2" />{{ $lesson->tr('title') }}</span>
                                        <span class="text-[13px] text-ink2">{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Enrollment box --}}
        <aside class="lg:sticky lg:top-24 lg:self-start" id="enroll">
            <x-ui.card class="rounded-3xl p-6 shadow-[0_6px_22px_rgb(14_94_111/0.09)]">
                <p class="text-[13.5px] text-ink2">{{ __('Course fee') }}</p>
                <p class="text-[32px] font-semibold leading-[1.1] tabular-nums"><x-money :amount="$course->price" /></p>
                <p class="text-[13px] text-ink2">{{ __('+ 15% VAT · total :total', ['total' => number_format((float) $course->priceWithVat(), 2).' SAR']) }}</p>

                @if ($course->openCohorts->isEmpty())
                    <h3 class="mt-6 text-sm font-semibold">{{ __('Choose your cohort') }}</h3>
                    <p class="mt-2 rounded-xl bg-sunk p-3 text-sm text-ink2">{{ __('New cohorts will open soon.') }}</p>
                @else
                    @php($firstOpenCohortId = $course->openCohorts->first(fn ($c) => ! in_array($c->id, $enrolledCohortIds))?->id)
                    <form method="POST" x-data="{ cohort: {{ $firstOpenCohortId ?? 'null' }} }" @change="if ($event.target.name === 'cohort') cohort = Number($event.target.value)" x-bind:action="'{{ url('/enroll') }}/' + cohort" class="mt-6 space-y-3">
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
                            <x-ui.button type="submit" size="lg" press full x-bind:disabled="!cohort" variant="gold" icon-end="chevron">{{ __('Enroll now') }}</x-ui.button>
                        @else
                            <x-ui.button size="lg" press full :href="route('register', ['track' => $track->code])" :variant="$isQuran ? 'em' : 'primary'">{{ __('Create an account to enroll') }}</x-ui.button>
                        @endauth
                    </form>
                @endif

                <ul class="mt-6 space-y-2 border-t border-line pt-4 text-[13.5px] text-ink2">
                    <li class="flex items-center gap-2"><x-ui.icon name="video" class="h-4 w-4" />{{ __('Weekly live class with your tutor') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="chat" class="h-4 w-4" />{{ __('Direct chat with your tutor') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="receipt" class="h-4 w-4" />{{ __('VAT invoice issued automatically') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="shield" class="h-4 w-4" />{{ $usesAlinmaGateway ? __('Secure payment via Alinma Pay') : __('Secure online payment') }}</li>
                </ul>
            </x-ui.card>
        </aside>
    </div>
</x-layouts.app>
