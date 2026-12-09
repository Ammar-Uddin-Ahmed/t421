<x-layouts.learner :title="$lesson->tr('title')">
    @php($isQuran = $course->track->isQuran())
    {{-- Lesson (redesign v2): top bar with back link and lesson context, practice and content in the main column,
         "up next" in the side column. No Quran text, Bismillah or translation is typed here: religious text may only come
         from the imported Tanzil data, and no word-by-word source exists yet. --}}
    <div class="border-b border-line bg-card">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center gap-4 px-4 py-4 sm:px-8">
            <a href="{{ route('learn.show', $enrollment) }}" class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-[14px] border border-line bg-card text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal" aria-label="{{ __('Back to :course', ['course' => $course->tr('title')]) }}"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" /></a>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13.5px]"><span class="font-medium">{{ $course->tr('title') }}</span> <span class="text-ink2">· {{ $lesson->module->tr('title') }}</span></p>
                <div class="mt-1.5"><x-ui.meter :value="max(2, $enrollment->progress_percent)" :tone="$isQuran ? 'em' : 'teal'" :label="__('Progress')" /></div>
            </div>
            <x-ui.chip :tone="$isQuran ? 'em' : 'teal'">{{ $course->track->tr('name') }}</x-ui.chip>
        </div>
    </div>

    <div class="mx-auto max-w-[1200px] px-4 py-8 sm:px-8 lg:py-10">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-6 lg:col-span-2">
                <div>
                    <h1 class="text-[28px] font-semibold leading-[1.15] tracking-[-0.02em] sm:text-[30px]">{{ $lesson->tr('title') }}</h1>
                    <p class="mt-1 text-[14px] text-ink2">{{ $lesson->duration_minutes }} {{ __('min') }}</p>
                </div>

                @if (! empty($practice))
                    <x-learn.phrase-practice :practice="$practice" />
                @endif

                @if ($lesson->video_url)
                    <div class="aspect-video overflow-hidden rounded-[28px] bg-ink-surface">
                        <iframe src="{{ $lesson->video_url }}" title="{{ __('Lesson video') }}" class="h-full w-full" allowfullscreen></iframe>
                    </div>
                @endif

                @if ($lesson->tr('content'))
                    <x-ui.card class="p-6 text-[15px] leading-relaxed">
                        <p>{{ $lesson->tr('content') }}</p>
                    </x-ui.card>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3">
                    @if ($previous)
                        <x-ui.button variant="quiet" :href="route('learn.lesson', [$enrollment, $previous])" icon="chevron" class="[&>svg]:rotate-180 rtl:[&>svg]:rotate-0">{{ __('Previous') }}</x-ui.button>
                    @else <span></span> @endif

                    <form method="POST" action="{{ route('learn.complete', [$enrollment, $lesson]) }}">@csrf
                        @if ($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                        <x-ui.button type="submit" variant="gold" size="lg" press :icon="$isCompleted ? 'check' : null" iconEnd="chevron" class="rtl:[&>svg:last-child]:rotate-180">
                            {{ $next ? ($isCompleted ? __('Next lesson') : __('Complete & continue')) : __('Complete lesson') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>

            <aside class="min-w-0 space-y-6">
                <x-ui.card class="space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Up next') }}</p>
                    @if ($hasQuiz)
                        <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="flex min-h-[56px] items-center gap-3 rounded-2xl text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal">
                            <x-ui.icon-tile icon="star" tone="ind" />
                            <span class="flex-1"><span class="block font-semibold">{{ __('Take the quiz') }}</span><span class="block text-[13.5px] text-ink2">{{ __('Check what you learned in this lesson.') }}</span></span>
                            <x-ui.icon name="chevron" class="h-4 w-4 text-ink2 rtl:rotate-180" />
                        </a>
                    @endif
                    @if ($next)
                        @if ($hasQuiz)<hr class="border-line">@endif
                        <div class="flex items-center gap-3">
                            <x-ui.icon-tile icon="play" :tone="$isQuran ? 'em' : 'teal'" />
                            <span class="flex-1"><span class="block font-semibold">{{ $next->tr('title') }}</span><span class="block text-[13.5px] text-ink2">{{ $next->duration_minutes }} {{ __('min') }}</span></span>
                        </div>
                    @elseif (! $hasQuiz)
                        <p class="text-[14px] text-ink2">{{ __('This is the last lesson in the course.') }}</p>
                    @endif
                </x-ui.card>

                <x-ui.card class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Questions?') }}</p>
                    <p class="text-[14px]">{{ __('Ask your tutor in the course chat.') }}</p>
                    <x-ui.button variant="quiet" size="sm" :href="route('chat')">{{ __('Open chat') }}</x-ui.button>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-layouts.learner>
