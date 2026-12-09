<x-layouts.learner :title="__('My learning')">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-1.5">
                <h1 class="text-[28px] font-semibold leading-[1.15] tracking-[-0.02em] sm:text-[30px]">{{ __('Welcome back, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</h1>
                <p class="text-[15px] text-ink2">{{ __('Pick up where you left off.') }}</p>
            </div>
            <x-ui.button variant="quiet" size="sm" :href="route('tracks.show', $user->studentProfile?->preferredTrack ?? 'professionals')">{{ __('Browse courses') }}</x-ui.button>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-6 lg:col-span-2">
                @if ($continueLesson)
                    @php($isQuranCourse = $continueLesson['enrollment']->course->track->isQuran())
                    <x-ui.hero-panel :tone="$isQuranCourse ? 'em' : 'teal'" class="flex flex-col gap-4 p-7 sm:p-8">
                        <span class="inline-flex min-h-[30px] items-center self-start rounded-full bg-white/15 px-3 text-[13px] font-medium">{{ $continueLesson['enrollment']->course->track->tr('name') }} · {{ $continueLesson['enrollment']->course->tr('title') }}</span>
                        <h2 class="text-[26px] font-semibold leading-[1.2] tracking-[-0.02em] sm:text-[30px]">{{ $continueLesson['lesson']->tr('title') }}</h2>
                        <div class="flex items-center gap-3">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-white/20" role="img" aria-label="{{ __('Progress') }} {{ $continueLesson['enrollment']->progress_percent }}%"><i class="block h-full rounded-full bg-gold" style="width: {{ max(2, $continueLesson['enrollment']->progress_percent) }}%"></i></div>
                            <span class="text-[13.5px] tabular-nums">{{ $continueLesson['enrollment']->progress_percent }}%</span>
                        </div>
                        <div><x-ui.button variant="gold" size="lg" press icon-end="chevron" :href="route('learn.lesson', [$continueLesson['enrollment'], $continueLesson['lesson']])">{{ __('Continue lesson') }}</x-ui.button></div>
                    </x-ui.hero-panel>
                @endif


                @if ($verse)
                    <x-ui.hero-panel gradient class="p-8">
                        <x-ui.skyline />
                        <p class="text-[13px] font-medium uppercase tracking-[0.06em] text-white/85">{{ __('Verse of the day') }} · {{ $verse['surah_name'] ? $verse['surah_name'].' ' : '' }}<bdi>{{ $verse['surah'] }}:{{ $verse['ayah'] }}</bdi></p>
                        <p lang="ar" dir="rtl" class="font-quran my-3 text-center text-[32px] leading-[1.8] sm:text-[40px]">{{ $verse['text'] }}</p>
                        <p class="text-center text-[12.5px] text-white/80">{{ $verse['credit'] }}</p>
                    </x-ui.hero-panel>
                @endif

                @if ($nextSession)
                    <x-ui.live-class-card :session="$nextSession" :timezone="$user->timezone" />
                @endif

                {{-- My courses --}}
                <section aria-labelledby="my-courses">
                    <h2 id="my-courses" class="text-[22px] font-semibold tracking-[-0.01em]">{{ __('Your courses') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @forelse ($enrollments as $enrollment)
                            @php($isQuran = $enrollment->course->track->isQuran())
                            <a href="{{ route('learn.show', $enrollment) }}" class="group block rounded-[20px] border border-line bg-card p-5 hover:border-line2 text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.chip :tone="$isQuran ? 'em' : 'teal'">{{ $enrollment->course->track->tr('name') }}</x-ui.chip>
                                    <span class="text-[13px] text-ink2">{{ $enrollment->cohort->name }}</span>
                                </div>
                                <h3 class="mt-3 text-[17px] font-semibold leading-snug group-hover:text-teal-x">{{ $enrollment->course->tr('title') }}</h3>
                                <p class="mt-1 text-[13.5px] text-ink2">{{ $enrollment->cohort->scheduleLabel() }}</p>
                                <div class="mt-4">
                                    <div class="mb-1.5 flex justify-between text-[13px]"><span class="text-ink2">{{ __('Progress') }}</span><span class="font-semibold tabular-nums">{{ $enrollment->progress_percent }}%</span></div>
                                    <x-ui.meter :value="max(2, $enrollment->progress_percent)" :tone="$isQuran ? 'em' : 'teal'" :label="__('Progress')" />
                                </div>
                            </a>
                        @empty
                            <x-ui.card class="col-span-full p-8 text-center">
                                <x-ui.icon name="book" class="mx-auto h-8 w-8 text-ink2" />
                                <p class="mt-3 font-semibold">{{ __('You are not enrolled in any course yet.') }}</p>
                                <p class="mt-1 text-[14px] text-ink2">{{ __('Pick a track and reserve your seat in the next cohort.') }}</p>
                                <div class="mt-4 flex flex-wrap justify-center gap-2">
                                    <x-ui.button :href="route('tracks.show', 'professionals')">{{ __('Lisan Pro') }}</x-ui.button>
                                    <x-ui.button variant="em" :href="route('tracks.show', 'quran')">{{ __('Lisan Quran') }}</x-ui.button>
                                </div>
                            </x-ui.card>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="min-w-0 space-y-6">
                <x-progress-card :progress="$progress" :quiet="$quietMode" />

                <x-dashboard.streak-goal-cards :start-href="$continueLesson ? route('learn.lesson', [$continueLesson['enrollment'], $continueLesson['lesson']]) : null" :streak-card="$streakCard" :daily-goal="$dailyGoal" :streak="$progress['current_streak']" :quiet="$quietMode" />

                <x-ui.card>
                    <div class="flex items-center justify-between"><h2 class="text-[17px] font-semibold">{{ __('Upcoming classes') }}</h2><x-ui.icon name="calendar" class="h-5 w-5 text-ink2" /></div>
                    <ul class="mt-3 divide-y divide-line">
                        @forelse ($upcomingSessions as $session)
                            <li class="py-3">
                                <p class="text-[14.5px] font-semibold">{{ $session->title }}</p>
                                <p class="text-[13px] text-ink2">{{ $session->cohort->course->tr('title') }}</p>
                                <p class="mt-1 text-[13px] font-medium text-teal-x">{{ $session->starts_at->timezone($user->timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</p>
                            </li>
                        @empty
                            <li class="py-3 text-[14px] text-ink2">{{ __('No other classes scheduled.') }}</li>
                        @endforelse
                    </ul>
                </x-ui.card>

                <x-ui.card>
                    <div class="flex items-center justify-between gap-2"><h2 class="text-[17px] font-semibold">{{ __('Messages') }}</h2><a href="{{ route('chat') }}" class="inline-flex min-h-[44px] items-center text-[13.5px] font-semibold text-teal-x focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal">{{ __('Open chat') }}</a></div>
                    <ul class="mt-1 space-y-1">
                        @forelse ($conversations as $conversation)
                            @php($unread = $conversation->unreadCountFor($user))
                            <li>
                                <a href="{{ route('chat', $conversation) }}" class="flex min-h-[44px] items-start gap-3 rounded-xl p-2 text-ink no-underline hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal">
                                    <x-ui.icon-tile :icon="$conversation->type === 'direct' ? 'chat' : 'group'" :tone="$conversation->type === 'direct' ? 'teal' : 'gold'" :size="36" />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2"><span class="truncate text-[14.5px] font-semibold">{{ $conversation->displayTitle($user) }}</span>@if ($unread)<x-ui.chip tone="on" class="!min-h-[22px] !px-2 !text-[12px]"><span class="sr-only">{{ __('Unread') }}</span>{{ $unread }}</x-ui.chip>@endif</span>
                                        <span class="block truncate text-[13px] text-ink2">{{ $conversation->latestMessage ? $conversation->latestMessage->user?->name.': '.$conversation->latestMessage->body : __('No messages yet') }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="py-2 text-[14px] text-ink2">{{ __('Your cohort chat appears here after you enroll.') }}</li>
                        @endforelse
                    </ul>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-layouts.learner>
