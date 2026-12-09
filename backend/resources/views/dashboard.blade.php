<x-layouts.learner :title="__('My learning')">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[14px] text-ink2">{{ __('Ahlan wa sahlan') }} 👋</p>
                <h1 class="text-[28px] font-semibold leading-tight sm:text-[34px]">{{ __('Welcome back, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</h1>
            </div>
            <x-ui.button variant="quiet" :href="route('tracks.show', $user->studentProfile?->preferredTrack ?? 'professionals')">{{ __('Browse courses') }}</x-ui.button>
        </div>

        <nav aria-label="{{ __('Shortcuts') }}" class="mt-8 grid grid-cols-3 gap-2 sm:grid-cols-6">
            <a href="{{ $continueLesson ? route('learn.lesson', [$continueLesson['enrollment'], $continueLesson['lesson']]) : route('tracks.show', 'professionals') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-teal shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="play" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Lessons') }}</span>
            </a>
            <a href="{{ route('tracks.show', 'professionals') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-teal shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="briefcase" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Lisan Pro') }}</span>
            </a>
            <a href="{{ route('tracks.show', 'quran') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-teal shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="book" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Lisan Quran') }}</span>
            </a>
            <a href="{{ route('leaderboard') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-gold-d shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="trophy" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Leaderboard') }}</span>
            </a>
            <a href="{{ route('chat') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-gold-d shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="chat" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Messages') }}</span>
            </a>
            <a href="{{ route('account') }}" class="group flex flex-col items-center gap-2 text-center text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-2xl p-2">
                <span class="grid h-[60px] w-[60px] place-items-center rounded-full bg-card text-gold-d shadow-[0_6px_14px_-4px_rgb(6_63_51/0.2)] transition group-hover:-translate-y-0.5"><x-ui.icon name="receipt" class="h-[26px] w-[26px]" /></span>
                <span class="text-[13.5px] font-semibold leading-tight">{{ __('Account & invoices') }}</span>
            </a>
        </nav>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-6 lg:col-span-2">
                <x-progress-card :progress="$progress" :quiet="$quietMode" />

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

                @if ($continueLesson)
                    @php($isQuranCourse = $continueLesson['enrollment']->course->track->isQuran())
                    <x-ui.card class="flex flex-wrap items-center gap-[18px] !p-[22px]">
                        <span class="grid h-14 w-14 flex-none place-items-center rounded-full bg-gold text-brand-900 shadow-[0_5px_0_var(--gold-d)]"><x-ui.icon name="play" class="h-6 w-6 rtl-flip" /></span>
                        <div class="min-w-0 flex-1">
                            <x-ui.chip :tone="$isQuranCourse ? 'em' : 'teal'">{{ $continueLesson['enrollment']->course->track->tr('name') }}</x-ui.chip>
                            <h2 class="mt-1.5 text-[17px] font-semibold leading-snug">{{ $continueLesson['enrollment']->course->tr('title') }}</h2>
                            <p class="text-[13.5px] text-ink2">{{ __('Next: :lesson', ['lesson' => $continueLesson['lesson']->tr('title')]) }}</p>
                        </div>
                        <x-ui.button variant="gold" press :href="route('learn.lesson', [$continueLesson['enrollment'], $continueLesson['lesson']])">{{ __('Continue') }}</x-ui.button>
                    </x-ui.card>
                @endif

                {{-- My courses --}}
                <section aria-labelledby="my-courses">
                    <h2 id="my-courses" class="text-[20px] font-semibold">{{ __('My courses') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @forelse ($enrollments as $enrollment)
                            @php($isQuran = $enrollment->course->track->isQuran())
                            <a href="{{ route('learn.show', $enrollment) }}" class="glass group block rounded-[20px] p-5 text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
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
