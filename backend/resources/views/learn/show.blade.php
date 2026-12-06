<x-layouts.learner :title="$course->tr('title')">
    @php($isQuran = $course->track->isQuran())
    @php($cohort = $enrollment->cohort)
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
        <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center gap-1 text-[14px] font-medium text-ink2 no-underline hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('My learning') }}</a>

        <x-ui.hero-panel :tone="$isQuran ? 'em' : 'teal'" gradient class="mt-2 p-6 sm:p-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="min-w-0">
                    <x-ui.chip tone="dark">{{ $course->track->tr('name') }}</x-ui.chip>
                    <h1 class="mt-3 text-[28px] font-semibold leading-tight sm:text-[32px]">{{ $course->tr('title') }}</h1>
                    <p class="mt-1 text-[14px] text-white/85">{{ $cohort->name }} · {{ $cohort->scheduleLabel() }}</p>
                </div>
                <div class="w-full max-w-xs">
                    <div class="mb-2 flex justify-between text-[14px]"><span class="text-white/85">{{ __('Your progress') }}</span><span class="font-semibold tabular-nums">{{ $enrollment->progress_percent }}%</span></div>
                    <x-ui.meter :value="max(2, $enrollment->progress_percent)" tone="dark" :label="__('Your progress')" />
                </div>
            </div>
        </x-ui.hero-panel>
    </div>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 pb-8 sm:px-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-4 lg:col-span-2">
            <h2 class="text-[20px] font-semibold">{{ __('Lessons') }}</h2>
            @php($nextLessonId = null)
            @foreach ($course->modules as $module)
                @foreach ($module->lessons as $lesson)
                    @if ($nextLessonId === null && ! in_array($lesson->id, $completedIds, true))@php($nextLessonId = $lesson->id)@endif
                @endforeach
            @endforeach
            @foreach ($course->modules as $i => $module)
                <x-ui.card class="overflow-hidden !p-0">
                    <div class="flex items-center justify-between gap-3 border-b border-line bg-sunk px-5 py-3">
                        <h3 class="font-semibold">{{ __('Module :n', ['n' => $i + 1]) }} · {{ $module->tr('title') }}</h3>
                        <span class="text-[13px] tabular-nums text-ink2">{{ $module->lessons->whereIn('id', $completedIds)->count() }}/{{ $module->lessons->count() }}</span>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach ($module->lessons as $lesson)
                            @php($done = in_array($lesson->id, $completedIds, true))
                            @php($isNext = $lesson->id === $nextLessonId)
                            <li>
                                <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" @if ($isNext) aria-current="step" @endif class="flex min-h-[60px] items-center gap-3 px-5 py-2 text-ink no-underline hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal">
                                    {{-- Round lesson node: done = green check, next = gold with a raised edge, the rest = numbered grey (every lesson stays openable, so there is no lock state). --}}
                                    <span @class(['flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-[15px] font-semibold tabular-nums', 'bg-ok text-white' => $done, 'bg-gold text-brand-900 shadow-[0_4px_0_var(--gold-d)]' => $isNext, 'bg-sunk text-ink2' => ! $done && ! $isNext])>
                                        @if ($done)<x-ui.icon name="check" class="h-5 w-5" />@elseif ($isNext)<x-ui.icon name="play" class="h-5 w-5 rtl-flip" />@else<bdi>{{ $loop->iteration }}</bdi>@endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[15px] {{ $done ? 'text-ink2' : 'font-medium' }}">{{ $lesson->tr('title') }}</span>
                                        <span class="block text-[13px] text-ink2">{{ $done ? __('Done') : ($isNext ? __('Next lesson') : '') }}</span>
                                    </span>
                                    <span class="text-[13px] tabular-nums text-ink2">{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
        </div>

        <aside class="min-w-0 space-y-6">
            {{-- Tutor --}}
            @if ($cohort->tutor)
                <x-ui.card>
                    <h2 class="text-[14px] font-semibold text-ink2">{{ __('Your tutor') }}</h2>
                    <div class="mt-3 flex items-center gap-3">
                        <x-ui.avatar :initials="$cohort->tutor->initials()" size="l" />
                        <div class="min-w-0"><p class="font-semibold">{{ $cohort->tutor->name }}</p><p class="text-[13px] text-ink2">{{ $cohort->tutor->tutorProfile?->tr('headline') }}</p></div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('learn.message-tutor', $enrollment) }}">@csrf
                            <x-ui.button type="submit" variant="quiet" size="sm" icon="chat" full>{{ __('Message') }}</x-ui.button>
                        </form>
                        @if ($cohort->conversation)
                            <x-ui.button variant="quiet" size="sm" icon="group" full :href="route('chat', $cohort->conversation)">{{ __('Cohort') }}</x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            @endif

            {{-- Live sessions --}}
            <x-ui.card>
                <h2 class="text-[17px] font-semibold">{{ __('Live classes') }}</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($cohort->liveSessions->take(8) as $session)
                        @php($past = $session->endsAt()->isPast() || $session->status === \App\Enums\LiveSessionStatus::Ended)
                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-sunk p-3">
                            <div class="min-w-0">
                                <p class="text-[14.5px] font-semibold">{{ $session->title }}</p>
                                <p class="text-[13px] text-ink2">{{ $session->starts_at->timezone(auth()->user()->timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</p>
                            </div>
                            @if ($session->isLiveNow() && $session->isJoinable())
                                <x-ui.button size="sm" variant="{{ $isQuran ? 'em' : 'primary' }}" :href="route('live.join', $session)" target="_blank"><span class="h-2 w-2 rounded-full bg-gold motion-safe:animate-pulse"></span>{{ __('Live now') }} · {{ __('Join') }}</x-ui.button>
                            @elseif ($session->isJoinable())
                                <x-ui.button size="sm" variant="quiet" :href="route('live.join', $session)" target="_blank">{{ __('Join') }}</x-ui.button>
                            @elseif ($past && $session->recording_url)
                                <x-ui.chip tone="teal" :href="$session->recording_url" icon="play" target="_blank">{{ __('Recording') }}</x-ui.chip>
                            @elseif ($past)
                                <x-ui.chip tone="dim">{{ __('Ended') }}</x-ui.chip>
                            @else
                                <span class="text-[13px] text-ink2">{{ $session->starts_at->diffForHumans() }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            {{-- Materials --}}
            <x-ui.card>
                <h2 class="text-[17px] font-semibold">{{ __('Materials') }}</h2>
                <ul class="mt-2">
                    @forelse ($course->materials as $material)
                        <li><a href="{{ $material->url }}" target="_blank" class="flex min-h-[44px] items-center gap-2 text-[14.5px] font-medium text-teal-x focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal"><x-ui.icon name="file" class="h-4 w-4" />{{ $material->title }}</a></li>
                    @empty
                        <li class="py-2 text-[14px] text-ink2">{{ __('No materials yet.') }}</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </aside>
    </div>
</x-layouts.learner>
