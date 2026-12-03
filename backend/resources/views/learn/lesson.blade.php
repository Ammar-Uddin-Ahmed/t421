<x-layouts.learner :title="$lesson->tr('title')">
    @php($isQuran = $course->track->isQuran())
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:py-10">
        <a href="{{ route('learn.show', $enrollment) }}" class="inline-flex min-h-[44px] items-center gap-1 text-[14px] font-medium text-ink2 no-underline hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $course->tr('title') }}</a>
        <h1 class="mt-2 text-[28px] font-semibold leading-tight">{{ $lesson->tr('title') }}</h1>
        <p class="mt-1 text-[14px] text-ink2">{{ $lesson->module->tr('title') }} · {{ $lesson->duration_minutes }} {{ __('min') }}</p>

        @if (! empty($practice))
            <x-learn.phrase-practice :practice="$practice" />
        @endif

        <x-ui.hero-panel :tone="$isQuran ? 'em' : 'teal'" class="mt-6 flex aspect-video items-center justify-center">
            @if ($lesson->video_url)
                <iframe src="{{ $lesson->video_url }}" title="{{ __('Lesson video') }}" class="h-full w-full rounded-[28px]" allowfullscreen></iframe>
            @else
                <div class="text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20"><x-ui.icon name="play" class="h-7 w-7" /></span>
                    <p class="mt-3 text-[14px] text-white/85">{{ __('Lesson video') }}</p>
                </div>
            @endif
        </x-ui.hero-panel>

        <x-ui.card class="mt-6 p-6 leading-relaxed">
            <p>{{ $lesson->tr('content') }}</p>
            @if ($isQuran)
                <div class="mt-6 rounded-[20px] bg-em-t p-5 text-center">
                    <p class="quran-text text-3xl text-em-x" dir="rtl">بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ</p>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                        @foreach ([['بِسْمِ', 'In the name'], ['ٱللَّهِ', 'of Allah'], ['ٱلرَّحْمَٰنِ', 'the Most Gracious'], ['ٱلرَّحِيمِ', 'the Most Merciful']] as [$ar, $en])
                            <div class="rounded-xl bg-card p-2"><p class="quran-text text-lg text-em-x">{{ $ar }}</p><p class="text-[13px] text-ink2">{{ __($en) }}</p></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mt-6 rounded-[20px] bg-teal-t p-5">
                    <p class="text-[14px] font-semibold text-teal-x">{{ __('Key phrases') }}</p>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ([['صباح الخير', 'Good morning'], ['تشرفت بمعرفتك', 'Pleased to meet you'], ['هل يمكننا تحديد موعد؟', 'Can we set an appointment?'], ['سأرسل لك بريداً إلكترونياً', 'I will send you an email']] as [$ar, $en])
                            <li class="rounded-xl bg-card p-3"><p class="font-arabic text-lg font-semibold" dir="rtl">{{ $ar }}</p><p class="text-[13px] text-ink2">{{ __($en) }}</p></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-ui.card>

        @if ($hasQuiz)
            <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="mt-6 flex min-h-[60px] items-center gap-3 rounded-[20px] border border-line bg-card p-4 text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
                <x-ui.icon-tile icon="star" tone="gold" />
                <span class="flex-1 font-semibold">{{ __('Take the quiz') }}</span>
                <x-ui.icon name="chevron" class="h-4 w-4 text-ink2 rtl:rotate-180" />
            </a>
        @endif

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            @if ($previous)
                <x-ui.button variant="quiet" :href="route('learn.lesson', [$enrollment, $previous])" icon="chevron" class="[&>svg]:rotate-180 rtl:[&>svg]:rotate-0">{{ __('Previous') }}</x-ui.button>
            @else <span></span> @endif

            <form method="POST" action="{{ route('learn.complete', [$enrollment, $lesson]) }}">@csrf
                @if ($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                <x-ui.button type="submit" :variant="$isQuran ? 'em' : 'primary'" press :icon="$isCompleted ? 'check' : null" iconEnd="chevron" class="rtl:[&>svg:last-child]:rotate-180">
                    {{ $next ? ($isCompleted ? __('Next lesson') : __('Complete & continue')) : __('Complete lesson') }}
                </x-ui.button>
            </form>
        </div>
    </div>
</x-layouts.learner>
