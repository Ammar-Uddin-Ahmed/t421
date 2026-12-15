<x-layouts.learner :title="__('My learning')">
    @php
        $firstName = \Illuminate\Support\Str::before($user->name, ' ');
        $continueHref = $continueLesson ? route('learn.lesson', [$continueLesson['enrollment'], $continueLesson['lesson']]) : null;
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Learner dashboard (design v5 "Riwaq"): a dark greeting band with the level card, the continue-learning card and the
         stat strip floating over its lower edge, then courses and the verse of the day on the left and the day's
         practice, classes and messages on the right. Only this site's track is listed; the other track's enrolments
         are reached through the sister-site card (DashboardController). The verse comes from the Tanzil import only. --}}
    <section class="relative overflow-hidden bg-ink-surface text-white">
        <x-star-pattern />
        <div class="relative mx-auto grid max-w-[1240px] items-center gap-10 px-4 pb-40 pt-12 sm:px-8 lg:grid-cols-12 lg:pt-16">
            <div class="flex flex-col gap-4 lg:col-span-7">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ now()->timezone($user->timezone)->locale(app()->getLocale())->translatedFormat('l j F') }}</p>
                <h1 class="text-[36px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[48px]">{{ __('Welcome back, :name', ['name' => $firstName]) }}<br><span class="text-gold">{{ __('Pick up where you left off.') }}</span></h1>
                <div class="mt-2 flex flex-wrap gap-3">
                    <a href="{{ route('tracks.show', $user->studentProfile?->preferredTrack ?? 'professionals') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold text-white no-underline shadow-[inset_0_0_0_1.5px_rgb(255_255_255/0.35)] hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Browse courses') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
                    <a href="{{ route('leaderboard') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="trophy" class="h-5 w-5 text-gold" />{{ __('Leaderboard') }}</a>
                    <a href="{{ route('badges') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="star" class="h-5 w-5 text-gold" />{{ __('My badges') }}</a>
                    {{-- F-115 my progress, F-114 missions, F-111 ratings --}}
                    <a href="{{ route('progress') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chart" class="h-5 w-5 text-gold" />{{ __('My progress') }}</a>
                    <a href="{{ route('missions') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="award" class="h-5 w-5 text-gold" />{{ __('Missions') }}</a>
                    <a href="{{ route('ratings') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="star" class="h-5 w-5 text-gold" />{{ __('Rate your teachers') }}</a>
                    <a href="{{ route('review') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="refresh" class="h-5 w-5 text-gold" />{{ __('Review') }}</a>
                    @if ($user->institutions()->exists())<a href="{{ route('institution') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold" data-testid="institution-link"><x-ui.icon name="building" class="h-5 w-5 text-gold" />{{ __('Institution portal') }}</a>@endif
                    <a href="{{ route('focus') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="bulb" class="h-5 w-5 text-gold" />{{ __('Focus areas') }}</a>
                    <a href="{{ route('alphabet') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="language" class="h-5 w-5 text-gold" />{{ __('Arabic alphabet') }}</a>
                    @if (app(\App\Services\Features::class)->enabled('quran_reader') && app(\App\Services\AppProfile::class)->key() !== 'pro')
                        <a href="{{ route('quran.index') }}" data-testid="dashboard-quran-link" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="book" class="h-5 w-5 text-gold" />{{ __('quran_study.title') }}</a>
                    @endif
                    <a href="{{ route('placement') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="gauge" class="h-5 w-5 text-gold" />{{ __('Placement test') }}</a>
                    @feature('religious_content')<a href="{{ route('content.index') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold" data-testid="religious-content-link"><x-ui.icon name="book" class="h-5 w-5 text-gold" />{{ __('Religious content') }}</a>@endfeature
                    @feature('ai_tutor')@unless ($user->isMinor())<a href="{{ route('ai-tutor.index') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-white/85 no-underline hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold" data-testid="ai-tutor-link"><x-ui.icon name="bulb" class="h-5 w-5 text-gold" />{{ __('ai.title') }}</a>@endunless @endfeature
                </div>
            </div>
            <div class="lg:col-span-5">
                <x-progress-card :progress="$progress" :quiet="$quietMode" class="mx-auto max-w-[440px] !bg-card shadow-2xl lg:me-0" />
            </div>
        </div>
    </section>

    <div class="relative mx-auto -mt-28 flex max-w-[1240px] flex-col gap-6 px-4 sm:px-8">
        @if ($continueLesson)
            @php($continueCourse = $continueLesson['enrollment']->course)
            @php($isQuranCourse = $continueCourse->track->isQuran())
            <article class="card-lift relative z-10 grid items-center gap-6 rounded-[32px] p-5 sm:p-6 md:grid-cols-[176px_1fr_auto] md:gap-8">
                <div @class(['frame-gold relative hidden h-48 items-center justify-center overflow-hidden rounded-[20px] px-4 text-center md:flex', 'bg-em-t' => $isQuranCourse, 'bg-teal-t' => ! $isQuranCourse])>
                    <x-star-pattern light />
                    <span @class(['relative font-arabic text-[20px] font-bold leading-snug', 'text-em-x' => $isQuranCourse, 'text-teal-x' => ! $isQuranCourse])><bdi>{{ $continueCourse->title_ar }}</bdi></span>
                </div>
                <div class="min-w-0">
                    <p class="ornament ornament-start text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ __('Continue lesson') }}</p>
                    <p class="mt-3 text-[14px] text-ink2"><span class="font-medium text-ink">{{ $continueCourse->tr('title') }}</span> · {{ $continueLesson['module']->tr('title') }}</p>
                    <h2 class="mt-1 text-[26px] font-semibold leading-[1.2] tracking-[-0.02em] sm:text-[30px]">{{ $continueLesson['lesson']->tr('title') }}</h2>
                    <div class="mt-4 flex max-w-[520px] items-center gap-3">
                        <x-ui.meter class="flex-1" :value="max(2, $continueLesson['enrollment']->progress_percent)" :tone="$isQuranCourse ? 'em' : 'teal'" :label="__('Progress')" />
                        <span class="text-[13.5px] font-semibold tabular-nums">{{ $continueLesson['enrollment']->progress_percent }}%</span>
                    </div>
                </div>
                <a href="{{ $continueHref }}" class="btn-gold inline-flex min-h-[56px] items-center justify-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline {{ $focus }}">{{ __('Continue lesson') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
            </article>
        @elseif ($enrollments->isEmpty())
            <article class="card-lift relative z-10 flex flex-col items-center gap-4 rounded-[32px] p-8 text-center md:flex-row md:text-start">
                <span class="grid h-16 w-16 flex-none place-items-center rounded-2xl bg-gold-t text-gold-x"><x-ui.icon name="book" class="h-8 w-8" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[19px] font-semibold">{{ __('You are not enrolled in any course yet.') }}</p>
                    <p class="mt-1 text-[14.5px] text-ink2">{{ __('Pick a track and reserve your seat in the next cohort.') }}</p>
                </div>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('tracks.show', 'professionals') }}" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold no-underline {{ $focus }}">{{ __('Lisan Pro') }}</a>
                    <a href="{{ route('tracks.show', 'quran') }}" class="btn-outline inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold no-underline {{ $focus }}">{{ __('Lisan Quran') }}</a>
                </div>
            </article>
        @endif

        <x-site.stat-strip :stats="[
            ['book', trans_choice(':count course|:count courses', $enrollments->count()), __('Your courses')],
            ['star', number_format($progress['points']), __('Points')],
            ['flame', __(':count-day streak', ['count' => $progress['current_streak']]), __('Streak')],
            ['check', $dailyGoal['done'].' / '.$dailyGoal['target'], __('Daily goal')],
        ]" />
    </div>

    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 pb-20 pt-14 sm:px-8 lg:grid-cols-12">
        <div class="min-w-0 space-y-10 lg:col-span-8">
            @if ($nextSession)
                <x-ui.live-class-card :session="$nextSession" :timezone="$user->timezone" class="!rounded-[28px]" />
            @endif

            {{-- My courses --}}
            <section aria-labelledby="my-courses">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 id="my-courses" class="text-[28px] font-semibold leading-tight tracking-[-0.02em]">{{ __('Your courses') }}</h2>
                    <span class="text-[14px] text-ink2">{{ trans_choice(':count course|:count courses', $enrollments->count()) }}</span>
                </div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach ($enrollments as $enrollment)
                        @php($isQuran = $enrollment->course->track->isQuran())
                        <a href="{{ route('learn.show', $enrollment) }}" class="card-lift group flex gap-4 rounded-[24px] p-4 text-ink no-underline transition motion-safe:hover:-translate-y-0.5 {{ $focus }}">
                            <span @class(['arch-sm frame-gold relative grid w-20 flex-none place-items-center overflow-hidden sm:w-24', 'bg-em-t text-em-x' => $isQuran, 'bg-teal-t text-teal-x' => ! $isQuran]) aria-hidden="true">
                                <x-star-pattern light />
                                <x-ui.icon :name="$isQuran ? 'book' : 'briefcase'" class="relative h-7 w-7" />
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col py-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <x-ui.chip :tone="$isQuran ? 'em' : 'teal'" class="!min-h-[26px] !text-[12px]">{{ $enrollment->course->track->tr('name') }}</x-ui.chip>
                                    <span class="truncate text-[12.5px] text-ink2">{{ $enrollment->cohort->name }}</span>
                                </span>
                                <span class="mt-2 text-[17px] font-semibold leading-snug group-hover:text-[var(--accent-ink)]">{{ $enrollment->course->tr('title') }}</span>
                                <span class="mt-0.5 text-[13px] text-ink2">{{ $enrollment->cohort->scheduleLabel() }}</span>
                                <span class="mt-auto flex items-center gap-2.5 pt-3">
                                    <x-ui.meter class="flex-1" :value="max(2, $enrollment->progress_percent)" :tone="$isQuran ? 'em' : 'teal'" :label="__('Progress')" />
                                    <span class="text-[13px] font-semibold tabular-nums">{{ $enrollment->progress_percent }}%</span>
                                </span>
                            </span>
                        </a>
                    @endforeach

                    @if ($sisterSite)
                        @php($sisterName = $sisterSite['track'] === \App\Models\Track::QURAN ? __('Lisan Quran') : __('Lisan Pro'))
                        <div data-sister-site="{{ $sisterSite['track'] }}" class="wash-gold frame-gold flex flex-col justify-between gap-4 rounded-[24px] p-5">
                            <div class="flex items-start gap-3">
                                <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-card text-gold-x"><x-ui.icon :name="$sisterSite['track'] === \App\Models\Track::QURAN ? 'book' : 'briefcase'" class="h-5 w-5" /></span>
                                <div class="min-w-0">
                                    <p class="text-[16px] font-semibold">{{ $sisterName }}</p>
                                    <p class="mt-0.5 text-[13.5px] text-ink2">{{ trans_choice('You have :count course on :site.|You have :count courses on :site.', $sisterSite['count'], ['site' => $sisterName]) }}</p>
                                </div>
                            </div>
                            @if ($sisterSite['url'])
                                <a href="{{ rtrim($sisterSite['url'], '/') }}/dashboard" class="btn-outline inline-flex min-h-[44px] items-center gap-2 self-start rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Visit :name', ['name' => $sisterName]) }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            @if ($verse)
                @php($surahName = app()->getLocale() === 'ar' && $verse['surah_name_ar'] ? $verse['surah_name_ar'] : $verse['surah_name'])
                <section class="wash-gold frame-gold relative overflow-hidden rounded-[32px] px-6 py-10 text-center sm:px-12" data-testid="verse-of-the-day">
                    <x-star-pattern light />
                    <div class="relative">
                        <p class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ __('Verse of the day') }} · {{ $surahName ? $surahName.' ' : '' }}<bdi>{{ $verse['surah'] }}:{{ $verse['ayah'] }}</bdi></p>
                        <p lang="ar" dir="rtl" class="font-quran mx-auto my-5 max-w-[760px] text-[30px] leading-[1.9] text-ink sm:text-[38px]" data-testid="verse-text">{{ $verse['text'] }}</p>
                        @php($verseTranslation = app()->getLocale() === 'ar' ? null : ($verse['translations'][app()->getLocale()] ?? $verse['translations']['en'] ?? null))
                        @if ($verseTranslation)
                            @php($translationLanguage = isset($verse['translations'][app()->getLocale()]) ? app()->getLocale() : 'en')
                            <p lang="{{ $translationLanguage }}" dir="{{ $translationLanguage === 'ur' ? 'rtl' : 'ltr' }}" class="mx-auto mb-2 max-w-[680px] text-[17px] leading-[1.7] text-ink" data-testid="verse-translation">{{ $verseTranslation['text'] }}</p>
                            <p class="mb-3 text-[12.5px] text-ink2">{{ __('Translation: :name', ['name' => $verseTranslation['name']]) }} · {{ $verseTranslation['credit'] }}</p>
                        @endif
                        <p class="text-[12.5px] text-ink2">{{ $verse['credit'] }}</p>
                        @feature('religious_content')
                            <p class="mt-4"><a href="{{ route('content.show', $verse['content_item_id']) }}" class="inline-flex min-h-[44px] items-center gap-2 text-[14px] font-semibold text-ink">{{ __('Chosen and reviewed by scholars') }}</a></p>
                        @endfeature
                    </div>
                </section>
            @endif
        </div>

        <aside class="min-w-0 space-y-6 lg:col-span-4">
            <x-dashboard.streak-goal-cards :start-href="$continueHref" :streak-card="$streakCard" :daily-goal="$dailyGoal" :streak="$progress['current_streak']" :quiet="$quietMode" />

            @feature('live_sessions')
            <section class="card-lift rounded-[24px] p-5">
                <div class="flex items-center justify-between"><h2 class="text-[17px] font-semibold">{{ __('Upcoming classes') }}</h2><span class="grid h-9 w-9 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="calendar" class="h-5 w-5" /></span></div>
                <ol class="mt-3 space-y-3">
                    @forelse ($upcomingSessions as $session)
                        @php($startsAt = $session->starts_at->timezone($user->timezone)->locale(app()->getLocale()))
                        <li class="flex items-start gap-3">
                            <span class="flex w-12 flex-none flex-col items-center rounded-xl border border-line bg-paper py-1.5 leading-none">
                                <span class="text-[11px] font-semibold uppercase text-gold-d">{{ $startsAt->translatedFormat('M') }}</span>
                                <span class="mt-1 text-[18px] font-semibold tabular-nums">{{ $startsAt->format('j') }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[14.5px] font-semibold">{{ $session->title }}</span>
                                <span class="block text-[13px] text-ink2">{{ $session->cohort->course->tr('title') }}</span>
                                <span class="mt-0.5 block text-[13px] font-medium text-[var(--accent-ink)]">{{ $startsAt->translatedFormat('D j M · H:i') }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="text-[14px] text-ink2">{{ __('No other classes scheduled.') }}</li>
                    @endforelse
                </ol>
            </section>
            @endfeature

            @chat
            <section class="card-lift rounded-[24px] p-5">
                <div class="flex items-center justify-between gap-2"><h2 class="text-[17px] font-semibold">{{ __('Messages') }}</h2><a href="{{ route('chat') }}" class="inline-flex min-h-[44px] items-center gap-1 text-[13.5px] font-semibold text-[var(--accent-ink)] no-underline {{ $focus }}">{{ __('Open chat') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a></div>
                <ul class="mt-1 space-y-1">
                    @forelse ($conversations as $conversation)
                        @php($unread = $conversation->unreadCountFor($user))
                        <li>
                            <a href="{{ route('chat', $conversation) }}" class="flex min-h-[44px] items-start gap-3 rounded-2xl p-2 text-ink no-underline hover:bg-sunk {{ $focus }}">
                                <x-ui.icon-tile :icon="$conversation->type === 'direct' ? 'chat' : 'group'" :tone="$conversation->type === 'direct' ? 'teal' : 'gold'" :size="36" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-2"><span class="truncate text-[14.5px] font-semibold">{{ $conversation->displayTitle($user) }}</span>@if ($unread)<x-ui.chip tone="on" class="!min-h-[22px] !px-2 !text-[12px]"><span class="sr-only">{{ __('Unread') }}</span>{{ $unread }}</x-ui.chip>@endif</span>
                                    <span class="block truncate text-[13px] text-ink2">{{ ! $conversation->latestMessage ? __('No messages yet') : (in_array($conversation->latestMessage->user_id, $blockedIds, true) ? __('Message hidden') : $conversation->latestMessage->user?->name.': '.$conversation->latestMessage->body) }}</span>
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="py-2 text-[14px] text-ink2">{{ __('Your cohort chat appears here after you enroll.') }}</li>
                    @endforelse
                </ul>
            </section>
            @endchat
        </aside>
    </div>
</x-layouts.learner>
