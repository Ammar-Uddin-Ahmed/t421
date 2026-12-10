<x-layouts.learner :title="$course->tr('title')">
    @php
        $isQuran = $course->track->isQuran();
        $cohort = $enrollment->cohort;
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $lessonCount = $course->modules->sum(fn ($module) => $module->lessons->count());
        $nextLessonId = null;
        $nextLesson = null;
        foreach ($course->modules as $module) {
            foreach ($module->lessons as $lesson) {
                if ($nextLessonId === null && ! in_array($lesson->id, $completedIds, true)) {
                    $nextLessonId = $lesson->id;
                    $nextLesson = $lesson;
                }
            }
        }
    @endphp
    {{-- Course syllabus (design v5): accent hero band with the arch cover, a floating progress strip, then the modules as a
         numbered path on the left and tutor, live classes and materials on the right. Every lesson stays openable. --}}
    <section class="relative overflow-hidden bg-[var(--accent)] text-white">
        <x-star-pattern class="opacity-30" />
        <div class="relative mx-auto grid max-w-[1240px] items-center gap-10 px-4 pb-32 pt-8 sm:px-8 lg:grid-cols-12 lg:pb-36">
            <div class="flex flex-col gap-4 lg:col-span-8">
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center gap-1.5 self-start text-[14px] font-medium text-white/80 no-underline hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('My learning') }}</a>
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ $course->track->tr('name') }}</p>
                <h1 class="text-[34px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[46px]">{{ $course->tr('title') }}</h1>
                <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[15px] text-white/80">
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="group" class="h-4 w-4 text-gold" />{{ $cohort->name }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-4 w-4 text-gold" />{{ $cohort->scheduleLabel() }}</span>
                </p>
            </div>
            <div class="hidden lg:col-span-4 lg:block">
                <div class="arch frame-gold relative mx-auto flex aspect-[4/5] max-w-[260px] items-center justify-center overflow-hidden bg-white/10 px-6 text-center">
                    <x-star-pattern class="opacity-50" />
                    <div class="absolute inset-3 arch border border-[color-mix(in_srgb,var(--gold)_50%,transparent)]" aria-hidden="true"></div>
                    <span class="relative font-arabic text-[26px] font-bold leading-snug"><bdi>{{ $course->title_ar }}</bdi></span>
                </div>
            </div>
        </div>
    </section>

    <div class="relative mx-auto -mt-20 max-w-[1240px] px-4 sm:px-8">
        <div class="card-lift relative z-10 grid items-center gap-6 rounded-[28px] p-6 md:grid-cols-[1fr_auto] lg:px-8">
            <div class="min-w-0">
                <div class="mb-2.5 flex items-baseline justify-between gap-3 text-[14px]">
                    <span class="font-semibold">{{ __('Your progress') }}</span>
                    <span class="text-ink2"><b class="text-[20px] font-semibold text-ink tabular-nums">{{ $enrollment->progress_percent }}%</b> · <bdi class="tabular-nums">{{ count($completedIds) }}/{{ $lessonCount }}</bdi> {{ __('Lessons') }}</span>
                </div>
                <x-ui.meter :value="max(2, $enrollment->progress_percent)" :tone="$isQuran ? 'em' : 'teal'" :label="__('Your progress')" />
                @if ($nextLesson)
                    <p class="mt-3 truncate text-[14px] text-ink2">{{ __('Next lesson') }}: <span class="font-medium text-ink">{{ $nextLesson->tr('title') }}</span></p>
                @endif
            </div>
            @if ($nextLesson)
                <a href="{{ route('learn.lesson', [$enrollment, $nextLesson]) }}" class="btn-gold inline-flex min-h-[56px] items-center justify-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline {{ $focus }}">{{ __('Continue lesson') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
            @endif
        </div>
    </div>

    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 pb-20 pt-14 sm:px-8 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-8">
            <h2 class="text-[28px] font-semibold leading-tight tracking-[-0.02em]">{{ __('Lessons') }}</h2>
            <ol class="mt-6 flex flex-col gap-6">
                @foreach ($course->modules as $i => $module)
                    @php($moduleDone = $module->lessons->whereIn('id', $completedIds)->count())
                    <li class="card-lift overflow-hidden rounded-[28px]">
                        <div class="flex items-center gap-4 border-b border-line px-6 py-5">
                            <span class="text-[34px] font-semibold leading-none text-gold-d tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-semibold uppercase tracking-[0.1em] text-gold-d">{{ __('Module :n', ['n' => $i + 1]) }}</p>
                                <h3 class="text-[18px] font-semibold leading-snug">{{ $module->tr('title') }}</h3>
                            </div>
                            <span @class(['rounded-full px-3 py-1 text-[13px] font-semibold tabular-nums', 'bg-ok-t text-ok' => $moduleDone === $module->lessons->count() && $moduleDone > 0, 'bg-sunk text-ink2' => ! ($moduleDone === $module->lessons->count() && $moduleDone > 0)])><bdi>{{ $moduleDone }}/{{ $module->lessons->count() }}</bdi></span>
                        </div>
                        <ul class="px-3 py-2">
                            @foreach ($module->lessons as $lesson)
                                @php($done = in_array($lesson->id, $completedIds, true))
                                @php($isNext = $lesson->id === $nextLessonId)
                                <li>
                                    <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" @if ($isNext) aria-current="step" @endif @class(['relative flex min-h-[64px] items-center gap-4 rounded-2xl px-3 py-2 text-ink no-underline hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--accent)]', 'wash-gold frame-gold' => $isNext])>
                                        {{-- Lesson node: done = green check, next = gold, the rest = numbered (every lesson stays openable, so there is no lock state). --}}
                                        <span @class(['flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[14px] font-semibold tabular-nums', 'bg-ok text-white' => $done, 'btn-gold' => $isNext, 'border border-line2 bg-card text-ink2' => ! $done && ! $isNext])>
                                            @if ($done)<x-ui.icon name="check" class="h-5 w-5" />@elseif ($isNext)<x-ui.icon name="play" class="h-5 w-5 rtl-flip" />@else<bdi>{{ $loop->iteration }}</bdi>@endif
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[15px] {{ $done ? 'text-ink2' : 'font-semibold' }}">{{ $lesson->tr('title') }}</span>
                                            @if ($done || $isNext)<span @class(['block text-[13px]', 'text-ok' => $done, 'font-medium text-gold-d' => $isNext])>{{ $done ? __('Done') : __('Next lesson') }}</span>@endif
                                        </span>
                                        <span class="inline-flex items-center gap-1 text-[13px] tabular-nums text-ink2"><x-ui.icon name="play" class="h-3.5 w-3.5 rtl-flip" />{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </div>

        <aside class="min-w-0 space-y-6 lg:col-span-4">
            {{-- Tutor --}}
            @if ($cohort->tutor)
                <section class="card-lift rounded-[24px] p-6 text-center">
                    <h2 class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ __('Your tutor') }}</h2>
                    <div class="mx-auto mt-4 grid h-20 w-20 place-items-center rounded-full bg-[var(--accent-t)] ring-2 ring-[color-mix(in_srgb,var(--gold)_60%,transparent)] ring-offset-4 ring-offset-card">
                        <x-ui.avatar :initials="$cohort->tutor->initials()" size="l" />
                    </div>
                    <p class="mt-4 text-[18px] font-semibold">{{ $cohort->tutor->name }}</p>
                    <p class="mt-0.5 text-[13.5px] text-ink2">{{ $cohort->tutor->tutorProfile?->tr('headline') }}</p>
                    <x-learn.teacher-trust :tutor="$cohort->tutor" />
                    @chat
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('learn.message-tutor', $enrollment) }}">@csrf
                            <button type="submit" class="btn-outline inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-full px-4 text-[14px] font-semibold {{ $focus }}"><x-ui.icon name="chat" class="h-4 w-4" />{{ __('Message') }}</button>
                        </form>
                        @if ($cohort->conversation)
                            <a href="{{ route('chat', $cohort->conversation) }}" class="btn-outline inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-full px-4 text-[14px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="group" class="h-4 w-4" />{{ __('Cohort') }}</a>
                        @endif
                    </div>
                    @endchat
                </section>
            @endif

            @if (app(\App\Services\Features::class)->enabled('live_sessions') && ! auth()->user()->isMinor())
            {{-- Live sessions (G-1: gate on, and never for a child account) --}}
            <section class="card-lift rounded-[24px] p-5">
                <div class="flex items-center justify-between"><h2 class="text-[17px] font-semibold">{{ __('Live classes') }}</h2><span class="grid h-9 w-9 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="video" class="h-5 w-5" /></span></div>
                <ul class="mt-4 space-y-2">
                    @foreach ($cohort->liveSessions->take(8) as $session)
                        @php($past = $session->endsAt()->isPast() || $session->status === \App\Enums\LiveSessionStatus::Ended)
                        <li @class(['flex items-center justify-between gap-3 rounded-2xl border p-3', 'border-line bg-paper' => ! $past, 'border-transparent bg-sunk/60' => $past])>
                            <div class="min-w-0">
                                <p @class(['text-[14.5px] font-semibold', 'text-ink2' => $past])>{{ $session->title }}</p>
                                <p class="text-[13px] text-ink2">{{ $session->starts_at->timezone(auth()->user()->timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</p>
                            </div>
                            @if ($session->isLiveNow() && $session->isJoinable())
                                <x-ui.button size="sm" variant="{{ $isQuran ? 'em' : 'primary' }}" :href="route('live.join', $session)" target="_blank"><span class="h-2 w-2 rounded-full bg-gold motion-safe:animate-pulse"></span>{{ __('Live now') }} · {{ __('Join') }}</x-ui.button>
                            @elseif ($session->isJoinable())
                                <a href="{{ route('live.join', $session) }}" target="_blank" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Join') }}</a>
                            @elseif ($past && $session->recording_url)
                                <x-ui.chip tone="teal" :href="$session->recording_url" icon="play" target="_blank">{{ __('Recording') }}</x-ui.chip>
                            @elseif ($past)
                                <x-ui.chip tone="dim">{{ __('Ended') }}</x-ui.chip>
                            @else
                                <span class="whitespace-nowrap text-[13px] text-ink2">{{ $session->starts_at->diffForHumans() }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
            @endif

            {{-- Materials --}}
            <section class="wash-gold frame-gold rounded-[24px] p-5">
                <h2 class="text-[17px] font-semibold">{{ __('Materials') }}</h2>
                <ul class="mt-2">
                    @forelse ($course->materials as $material)
                        <li><a href="{{ $material->url }}" target="_blank" class="flex min-h-[44px] items-center gap-3 text-[14.5px] font-medium text-[var(--accent-ink)] {{ $focus }}"><span class="grid h-8 w-8 flex-none place-items-center rounded-lg bg-card text-gold-x"><x-ui.icon name="file" class="h-4 w-4" /></span>{{ $material->title }}</a></li>
                    @empty
                        <li class="py-2 text-[14px] text-ink2">{{ __('No materials yet.') }}</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.learner>
