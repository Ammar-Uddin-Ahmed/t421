<x-layouts.app :title="__('My learning')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-muted">{{ __('Ahlan wa sahlan') }} 👋</p>
                <h1 class="text-2xl font-extrabold sm:text-3xl">{{ __('Welcome back, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</h1>
            </div>
            <a href="{{ route('tracks.show', $user->studentProfile?->preferredTrack ?? 'professionals') }}" class="btn btn-secondary">{{ __('Browse courses') }}</a>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-progress-card :progress="$progress" />

                {{-- Next live session --}}
                @if ($nextSession)
                    @php($isQuran = $nextSession->cohort->course->track->isQuran())
                    <section @class(['relative overflow-hidden rounded-hero p-6 text-white sm:p-8', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-brand-900' => ! $isQuran])>
                        <div class="absolute -end-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
                        <div class="relative flex flex-wrap items-center justify-between gap-6">
                            <div>
                                @if ($nextSession->isLiveNow())
                                    <span class="pill bg-white/20 text-white"><span class="h-2 w-2 animate-pulse rounded-full bg-green-300"></span>{{ __('Live now') }}</span>
                                @else
                                    <span class="pill bg-white/15 text-white"><x-lisan-icon name="calendar" class="h-3.5 w-3.5" />{{ __('Next live class') }}</span>
                                @endif
                                <h2 class="mt-3 text-2xl font-extrabold">{{ $nextSession->title }}</h2>
                                <p class="mt-1 text-white/80">{{ $nextSession->cohort->course->tr('title') }} · {{ $nextSession->cohort->name }}</p>
                                <p class="mt-3 flex items-center gap-2 text-sm text-white/90"><x-lisan-icon name="clock" class="h-4 w-4" />{{ $nextSession->starts_at->timezone($user->timezone)->locale(app()->getLocale())->translatedFormat('l j M · H:i') }} <span class="text-white/60">({{ $nextSession->starts_at->diffForHumans() }})</span></p>
                                @if ($nextSession->tutor)<p class="mt-1 text-sm text-white/80">{{ __('with :name', ['name' => $nextSession->tutor->name]) }}</p>@endif
                            </div>
                            @if ($nextSession->isJoinable())
                                <a href="{{ route('live.join', $nextSession) }}" target="_blank" class="btn btn-white btn-lg"><x-lisan-icon name="video" class="h-5 w-5" />{{ __('Join class') }}</a>
                            @else
                                <span class="rounded-lg bg-white/10 px-4 py-3 text-center text-xs text-white/80">{{ __('Join opens 10 minutes before the start') }}</span>
                            @endif
                        </div>
                    </section>
                @endif

                {{-- My courses --}}
                <section>
                    <h2 class="text-lg font-bold">{{ __('My courses') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @forelse ($enrollments as $enrollment)
                            @php($isQuran = $enrollment->course->track->isQuran())
                            <a href="{{ route('learn.show', $enrollment) }}" class="card group p-5 transition hover:shadow-md">
                                <div class="flex items-center justify-between">
                                    <x-track-badge :track="$enrollment->course->track" />
                                    <span class="text-xs text-muted">{{ $enrollment->cohort->name }}</span>
                                </div>
                                <h3 class="mt-3 font-bold group-hover:text-link">{{ $enrollment->course->tr('title') }}</h3>
                                <p class="mt-1 text-xs text-muted">{{ $enrollment->cohort->scheduleLabel() }}</p>
                                <div class="mt-4">
                                    <div class="flex justify-between text-xs"><span class="text-muted">{{ __('Progress') }}</span><span class="font-semibold">{{ $enrollment->progress_percent }}%</span></div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-sand-200">
                                        <div @class(['h-full rounded-full', 'bg-quran-600' => $isQuran, 'bg-pro-600' => ! $isQuran]) style="width: {{ max(2, $enrollment->progress_percent) }}%"></div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="card col-span-full p-8 text-center">
                                <x-lisan-icon name="book" class="mx-auto h-8 w-8 text-muted" />
                                <p class="mt-3 font-semibold">{{ __('You are not enrolled in any course yet.') }}</p>
                                <p class="mt-1 text-sm text-muted">{{ __('Pick a track and reserve your seat in the next cohort.') }}</p>
                                <div class="mt-4 flex justify-center gap-2">
                                    <a href="{{ route('tracks.show', 'professionals') }}" class="btn btn-pro">{{ __('Lisan Pro') }}</a>
                                    <a href="{{ route('tracks.show', 'quran') }}" class="btn btn-quran">{{ __('Lisan Quran') }}</a>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="card p-5">
                    <div class="flex items-center justify-between"><h2 class="font-bold">{{ __('Upcoming classes') }}</h2><x-lisan-icon name="calendar" class="h-5 w-5 text-muted" /></div>
                    <ul class="mt-3 divide-y divide-sand-200">
                        @forelse ($upcomingSessions as $session)
                            <li class="py-3">
                                <p class="text-sm font-semibold">{{ $session->title }}</p>
                                <p class="text-xs text-muted">{{ $session->cohort->course->tr('title') }}</p>
                                <p class="mt-1 text-xs text-link">{{ $session->starts_at->timezone($user->timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</p>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-muted">{{ __('No other classes scheduled.') }}</li>
                        @endforelse
                    </ul>
                </section>

                <section class="card p-5">
                    <div class="flex items-center justify-between"><h2 class="font-bold">{{ __('Messages') }}</h2><a href="{{ route('chat') }}" class="text-xs font-semibold text-link">{{ __('Open chat') }}</a></div>
                    <ul class="mt-3 space-y-3">
                        @forelse ($conversations as $conversation)
                            @php($unread = $conversation->unreadCountFor($user))
                            <li>
                                <a href="{{ route('chat', $conversation) }}" class="flex items-start gap-3 rounded-lg p-2 hover:bg-sand-50">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $conversation->type === 'direct' ? 'bg-brand-700' : 'bg-gold-500' }} text-white"><x-lisan-icon :name="$conversation->type === 'direct' ? 'chat' : 'users'" class="h-4 w-4" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2"><span class="truncate text-sm font-semibold">{{ $conversation->displayTitle($user) }}</span>@if ($unread)<span class="pill bg-brand-700 text-white">{{ $unread }}</span>@endif</span>
                                        <span class="block truncate text-xs text-muted">{{ $conversation->latestMessage?->user?->name }}: {{ $conversation->latestMessage?->body }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="text-sm text-muted">{{ __('Your cohort chat appears here after you enroll.') }}</li>
                        @endforelse
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
