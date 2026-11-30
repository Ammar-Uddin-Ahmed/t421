<x-layouts.app :title="$course->tr('title')">
    @php($isQuran = $course->track->isQuran())
    @php($cohort = $enrollment->cohort)
    <section class="border-b border-sand-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-lisan-icon name="chevron" class="h-4 w-4 rotate-180" />{{ __('My learning') }}</a>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-6">
                <div>
                    <x-track-badge :track="$course->track" />
                    <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">{{ $course->tr('title') }}</h1>
                    <p class="mt-1 text-sm text-muted">{{ $cohort->name }} · {{ $cohort->scheduleLabel() }}</p>
                </div>
                <div class="w-full max-w-xs">
                    <div class="flex justify-between text-sm"><span class="text-muted">{{ __('Your progress') }}</span><span class="font-bold">{{ $enrollment->progress_percent }}%</span></div>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-sand-200"><div @class(['h-full rounded-full', 'bg-quran-600' => $isQuran, 'bg-pro-600' => ! $isQuran]) style="width: {{ max(2, $enrollment->progress_percent) }}%"></div></div>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <h2 class="text-lg font-bold">{{ __('Lessons') }}</h2>
            @foreach ($course->modules as $i => $module)
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-sand-200 bg-sand-50/70 px-5 py-3">
                        <p class="font-semibold">{{ __('Module :n', ['n' => $i + 1]) }} · {{ $module->tr('title') }}</p>
                        <span class="text-xs text-muted">{{ $module->lessons->whereIn('id', $completedIds)->count() }}/{{ $module->lessons->count() }}</span>
                    </div>
                    <ul class="divide-y divide-sand-200">
                        @foreach ($module->lessons as $lesson)
                            @php($done = in_array($lesson->id, $completedIds, true))
                            <li>
                                <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-sand-50">
                                    <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full border', 'border-success bg-success text-white' => $done, 'border-sand-300 text-muted' => ! $done])>
                                        <x-lisan-icon :name="$done ? 'check' : 'play'" class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="flex-1 text-sm {{ $done ? 'text-muted' : 'font-medium' }}">{{ $lesson->tr('title') }}</span>
                                    <span class="text-xs text-muted">{{ $lesson->duration_minutes }} {{ __('min') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <aside class="space-y-6">
            {{-- Tutor --}}
            @if ($cohort->tutor)
                <section class="card p-5">
                    <h2 class="text-sm font-semibold text-muted">{{ __('Your tutor') }}</h2>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-700 font-bold text-white">{{ $cohort->tutor->initials() }}</span>
                        <div><p class="font-bold">{{ $cohort->tutor->name }}</p><p class="text-xs text-muted">{{ $cohort->tutor->tutorProfile?->tr('headline') }}</p></div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('learn.message-tutor', $enrollment) }}">@csrf
                            <button class="btn btn-secondary w-full"><x-lisan-icon name="chat" class="h-4 w-4" />{{ __('Message') }}</button>
                        </form>
                        @if ($cohort->conversation)
                            <a href="{{ route('chat', $cohort->conversation) }}" class="btn btn-secondary"><x-lisan-icon name="users" class="h-4 w-4" />{{ __('Cohort') }}</a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Live sessions --}}
            <section class="card p-5">
                <h2 class="font-bold">{{ __('Live classes') }}</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($cohort->liveSessions->take(8) as $session)
                        @php($past = $session->endsAt()->isPast() || $session->status === \App\Enums\LiveSessionStatus::Ended)
                        <li class="flex items-center justify-between gap-3 rounded-lg border border-sand-200 p-3 {{ $past ? 'opacity-60' : '' }}">
                            <div>
                                <p class="text-sm font-semibold">{{ $session->title }}</p>
                                <p class="text-xs text-muted">{{ $session->starts_at->timezone(auth()->user()->timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</p>
                            </div>
                            @if ($session->isLiveNow() && $session->isJoinable())
                                <a href="{{ route('live.join', $session) }}" target="_blank" class="btn {{ $isQuran ? 'btn-quran' : 'btn-pro' }} min-h-9 px-3 text-xs"><span class="h-2 w-2 animate-pulse rounded-full bg-green-300"></span>{{ __('Join') }}</a>
                            @elseif ($session->isJoinable())
                                <a href="{{ route('live.join', $session) }}" target="_blank" class="btn btn-secondary min-h-9 px-3 text-xs">{{ __('Join') }}</a>
                            @elseif ($past && $session->recording_url)
                                <a href="{{ $session->recording_url }}" target="_blank" class="text-xs font-semibold text-brand-700">{{ __('Recording') }}</a>
                            @elseif ($past)
                                <span class="text-xs text-muted">{{ __('Ended') }}</span>
                            @else
                                <span class="text-xs text-muted">{{ $session->starts_at->diffForHumans() }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Materials --}}
            <section class="card p-5">
                <h2 class="font-bold">{{ __('Materials') }}</h2>
                <ul class="mt-3 space-y-2">
                    @forelse ($course->materials as $material)
                        <li><a href="{{ $material->url }}" target="_blank" class="flex items-center gap-2 text-sm text-brand-700 hover:underline"><x-lisan-icon name="file" class="h-4 w-4" />{{ $material->title }}</a></li>
                    @empty
                        <li class="text-sm text-muted">{{ __('No materials yet.') }}</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.app>
