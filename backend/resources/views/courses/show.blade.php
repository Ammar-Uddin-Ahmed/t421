<x-layouts.app :title="$course->tr('title')">
    @php($isQuran = $track->isQuran())
    <section @class(['text-white', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-brand-900' => ! $isQuran])>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <nav class="flex items-center gap-1.5 text-sm text-white/70">
                <a href="{{ route('tracks.show', $track) }}" class="hover:text-white">{{ $track->tr('name') }}</a>
                <x-lisan-icon name="chevron" class="h-4 w-4" />
                <span class="text-white">{{ $course->tr('title') }}</span>
            </nav>
            <div class="mt-4 max-w-3xl">
                <p class="text-xl font-semibold text-white/80"><bdi>{{ app()->getLocale() === 'ar' ? $course->title_en : $course->title_ar }}</bdi></p>
                <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $course->tr('title') }}</h1>
                <p class="mt-3 text-lg text-white/85">{{ $course->tr('summary') }}</p>
                <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/85">
                    <span class="flex items-center gap-1.5"><x-lisan-icon name="sparkle" class="h-4 w-4" />{{ $course->level->label() }}</span>
                    <span class="flex items-center gap-1.5"><x-lisan-icon name="calendar" class="h-4 w-4" />{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
                    <span class="flex items-center gap-1.5"><x-lisan-icon name="book" class="h-4 w-4" />{{ trans_choice(':count lesson|:count lessons', $course->lessons_count) }}</span>
                    <span class="flex items-center gap-1.5"><x-lisan-icon name="video" class="h-4 w-4" />{{ __('1 live class / week') }}</span>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <section class="card p-6">
                <h2 class="text-lg font-bold">{{ __('What you will be able to do') }}</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($course->outcomes() as $outcome)
                        <li class="flex gap-2.5 text-sm"><span @class(['mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full', 'bg-quran-100 text-quran-700' => $isQuran, 'bg-pro-100 text-pro-700' => ! $isQuran])><x-lisan-icon name="check" class="h-3.5 w-3.5" /></span>{{ $outcome }}</li>
                    @endforeach
                </ul>
                <p class="mt-6 text-sm leading-relaxed text-muted">{{ $course->tr('description') }}</p>
            </section>

            <section>
                <h2 class="text-lg font-bold">{{ __('Syllabus') }}</h2>
                <div class="mt-4 space-y-3" x-data="{ open: 0 }">
                    @foreach ($course->modules as $i => $module)
                        <div class="card overflow-hidden">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 p-4 text-start">
                                <span class="flex items-center gap-3">
                                    <span @class(['flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold', 'bg-quran-50 text-quran-700' => $isQuran, 'bg-pro-50 text-pro-700' => ! $isQuran])>{{ $i + 1 }}</span>
                                    <span class="font-semibold">{{ $module->tr('title') }}</span>
                                </span>
                                <span class="flex items-center gap-2 text-xs text-muted">{{ trans_choice(':count lesson|:count lessons', $module->lessons->count()) }}<x-lisan-icon name="chevron" class="h-4 w-4 transition" x-bind:class="open === {{ $i }} ? 'rotate-90' : ''" /></span>
                            </button>
                            <ul x-cloak x-show="open === {{ $i }}" x-collapse class="border-t border-sand-200 bg-sand-50/60 px-4 py-2">
                                @foreach ($module->lessons as $lesson)
                                    <li class="flex items-center justify-between py-2 text-sm">
                                        <span class="flex items-center gap-2"><x-lisan-icon :name="$lesson->is_preview ? 'play' : 'lock'" class="h-4 w-4 text-muted" />{{ $lesson->tr('title') }}</span>
                                        <span class="text-xs text-muted">{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Enrollment box --}}
        <aside class="lg:sticky lg:top-24 lg:self-start" id="enroll">
            <div class="card p-6">
                <p class="text-sm text-muted">{{ __('Course fee') }}</p>
                <p class="text-3xl font-extrabold"><x-money :amount="$course->price" /></p>
                <p class="text-xs text-muted">{{ __('+ 15% VAT · total :total', ['total' => number_format((float) $course->priceWithVat(), 2).' SAR']) }}</p>

                <h3 class="mt-6 text-sm font-semibold">{{ __('Choose your cohort') }}</h3>
                @if ($course->openCohorts->isEmpty())
                    <p class="mt-2 rounded-lg bg-sand-100 p-3 text-sm text-muted">{{ __('New cohorts will open soon.') }}</p>
                @else
                    <form method="POST" x-data="{ cohort: {{ $course->openCohorts->first(fn ($c) => ! in_array($c->id, $enrolledCohortIds))?->id ?? 'null' }} }" x-bind:action="'{{ url('/enroll') }}/' + cohort" class="mt-3 space-y-3">
                        @csrf
                        @foreach ($course->openCohorts as $cohort)
                            @php($enrolled = in_array($cohort->id, $enrolledCohortIds))
                            <label @class(['block cursor-pointer rounded-lg border p-3.5 transition', 'opacity-60 cursor-not-allowed' => $enrolled || ! $cohort->isEnrollable()]) x-bind:class="cohort === {{ $cohort->id }} ? '{{ $isQuran ? 'border-quran-600 bg-quran-50' : 'border-pro-600 bg-pro-50' }}' : 'border-sand-300'">
                                <input type="radio" class="sr-only" value="{{ $cohort->id }}" x-model.number="cohort" @disabled($enrolled || ! $cohort->isEnrollable())>
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold">{{ $cohort->name }}</span>
                                    @if ($enrolled)
                                        <span class="pill bg-success/10 text-success">{{ __('Enrolled') }}</span>
                                    @else
                                        <span class="text-xs text-muted">{{ trans_choice(':count seat left|:count seats left', $cohort->seatsLeft()) }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-muted">{{ __('Starts :date', ['date' => $cohort->starts_on->translatedFormat('j M Y')]) }} · {{ $cohort->scheduleLabel() }}</p>
                                @if ($cohort->tutor)
                                    <p class="mt-2 flex items-center gap-2 text-xs"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-700 text-[10px] font-bold text-white">{{ $cohort->tutor->initials() }}</span>{{ $cohort->tutor->name }}</p>
                                @endif
                            </label>
                        @endforeach

                        @auth
                            <button type="submit" x-bind:disabled="!cohort" class="btn btn-lg w-full {{ $isQuran ? 'btn-quran' : 'btn-pro' }}">{{ __('Enroll now') }} <x-lisan-icon name="arrow" class="h-4 w-4" /></button>
                        @else
                            <a href="{{ route('register', ['track' => $track->code]) }}" class="btn btn-lg w-full {{ $isQuran ? 'btn-quran' : 'btn-pro' }}">{{ __('Create an account to enroll') }}</a>
                        @endauth
                    </form>
                @endif

                <ul class="mt-6 space-y-2 border-t border-sand-200 pt-4 text-sm text-muted">
                    <li class="flex items-center gap-2"><x-lisan-icon name="video" class="h-4 w-4" />{{ __('Weekly live class with your tutor') }}</li>
                    <li class="flex items-center gap-2"><x-lisan-icon name="chat" class="h-4 w-4" />{{ __('Direct chat with your tutor') }}</li>
                    <li class="flex items-center gap-2"><x-lisan-icon name="receipt" class="h-4 w-4" />{{ __('VAT invoice issued automatically') }}</li>
                    <li class="flex items-center gap-2"><x-lisan-icon name="shield" class="h-4 w-4" />{{ $usesAlinmaGateway ? __('Secure payment via Alinma Pay') : __('Secure online payment') }}</li>
                </ul>
            </div>
        </aside>
    </div>
</x-layouts.app>
