<x-layouts.app :title="$lesson->tr('title')">
    @php($isQuran = $course->track->isQuran())
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <a href="{{ route('learn.show', $enrollment) }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-lisan-icon name="chevron" class="h-4 w-4 rotate-180" />{{ $course->tr('title') }}</a>
        <h1 class="mt-3 text-2xl font-extrabold">{{ $lesson->tr('title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ $lesson->module->tr('title') }} · {{ $lesson->duration_minutes }} {{ __('min') }}</p>

        <div @class(['mt-6 flex aspect-video items-center justify-center rounded-hero text-white', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-brand-900' => ! $isQuran])>
            @if ($lesson->video_url)
                <iframe src="{{ $lesson->video_url }}" class="h-full w-full rounded-hero" allowfullscreen></iframe>
            @else
                <div class="text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20"><x-lisan-icon name="play" class="h-7 w-7" /></span>
                    <p class="mt-3 text-sm text-white/80">{{ __('Lesson video') }}</p>
                </div>
            @endif
        </div>

        <article class="card mt-6 p-6 leading-relaxed">
            <p>{{ $lesson->tr('content') }}</p>
            @if ($isQuran)
                <div class="mt-6 rounded-card bg-quran-50 p-5 text-center">
                    <p class="quran-text text-3xl text-quran-ink" dir="rtl">بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ</p>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                        @foreach ([['بِسْمِ', 'In the name'], ['ٱللَّهِ', 'of Allah'], ['ٱلرَّحْمَٰنِ', 'the Most Gracious'], ['ٱلرَّحِيمِ', 'the Most Merciful']] as [$ar, $en])
                            <div class="rounded-lg bg-surface p-2"><p class="quran-text text-lg text-quran-ink">{{ $ar }}</p><p class="text-xs text-muted">{{ __($en) }}</p></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mt-6 rounded-card bg-pro-50 p-5">
                    <p class="text-sm font-semibold text-pro-ink">{{ __('Key phrases') }}</p>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ([['صباح الخير', 'Good morning'], ['تشرفت بمعرفتك', 'Pleased to meet you'], ['هل يمكننا تحديد موعد؟', 'Can we set an appointment?'], ['سأرسل لك بريداً إلكترونياً', 'I will send you an email']] as [$ar, $en])
                            <li class="rounded-lg bg-surface p-3"><p class="font-arabic text-lg font-semibold" dir="rtl">{{ $ar }}</p><p class="text-xs text-muted">{{ __($en) }}</p></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </article>

        @if ($hasQuiz)
            <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="card mt-6 flex items-center gap-3 p-4 transition hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-100 text-gold-500"><x-lisan-icon name="star" class="h-5 w-5" /></span>
                <span class="flex-1 font-semibold">{{ __('Take the quiz') }}</span>
                <x-lisan-icon name="arrow" class="h-4 w-4 text-muted" />
            </a>
        @endif

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            @if ($previous)
                <a href="{{ route('learn.lesson', [$enrollment, $previous]) }}" class="btn btn-secondary"><x-lisan-icon name="arrow" class="h-4 w-4 rotate-180" />{{ __('Previous') }}</a>
            @else <span></span> @endif

            <form method="POST" action="{{ route('learn.complete', [$enrollment, $lesson]) }}">@csrf
                @if ($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                <button class="btn {{ $isQuran ? 'btn-quran' : 'btn-pro' }}">
                    @if ($isCompleted)<x-lisan-icon name="check" class="h-4 w-4" />@endif
                    {{ $next ? ($isCompleted ? __('Next lesson') : __('Complete & continue')) : __('Complete lesson') }}
                    <x-lisan-icon name="arrow" class="h-4 w-4" />
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
