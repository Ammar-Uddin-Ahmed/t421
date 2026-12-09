<x-layouts.learner :title="$lesson->tr('title')">
    @php
        $isQuran = $course->track->isQuran();
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Lesson (design v5): a slim context bar, then one centred reading column (title, phrase practice, video, notes,
         lesson navigation) with "up next" and "questions" as two cards underneath. No Quran text, Bismillah or
         translation is typed here: religious text may only come from the imported Tanzil data, and no word-by-word
         source exists yet. --}}
    <div class="border-b border-line bg-card/80 backdrop-blur">
        <div class="mx-auto flex max-w-[1040px] items-center gap-4 px-4 py-3 sm:px-8">
            <a href="{{ route('learn.show', $enrollment) }}" class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-full border border-line bg-card text-ink {{ $focus }}" aria-label="{{ __('Back to :course', ['course' => $course->tr('title')]) }}"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" /></a>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13.5px]"><span class="font-semibold">{{ $course->tr('title') }}</span> <span class="text-ink2">· {{ $lesson->module->tr('title') }}</span></p>
                <div class="mt-1.5 flex items-center gap-2.5">
                    <x-ui.meter class="flex-1" :value="max(2, $enrollment->progress_percent)" :tone="$isQuran ? 'em' : 'teal'" :label="__('Progress')" />
                    <span class="text-[12.5px] font-semibold tabular-nums text-ink2">{{ $enrollment->progress_percent }}%</span>
                </div>
            </div>
            <x-ui.chip :tone="$isQuran ? 'em' : 'teal'" class="hidden sm:inline-flex">{{ $course->track->tr('name') }}</x-ui.chip>
        </div>
    </div>

    <article class="mx-auto max-w-[860px] px-4 pb-20 pt-12 sm:px-8">
        <header class="text-center">
            <p class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.12em]">{{ $lesson->module->tr('title') }}</p>
            <h1 class="mx-auto mt-4 max-w-[720px] text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[44px]">{{ $lesson->tr('title') }}</h1>
            <p class="mt-3 inline-flex items-center gap-1.5 text-[14px] text-ink2"><x-ui.icon name="play" class="h-4 w-4 text-gold-d rtl-flip" />{{ $lesson->duration_minutes }} {{ __('min') }}</p>
        </header>

        <div class="mt-4 space-y-8">
            {{-- D-3: nothing loads before a click. A YouTube or Vimeo player is created only when the learner presses
                 play, and child accounts never get one (VideoEmbed::forViewer). Self-hosted files use preload="none". --}}
            @php($video = \App\Support\VideoEmbed::forViewer($lesson->video_url, auth()->user()))
            @if ($video?->type === 'iframe')
                <div class="frame-gold aspect-video overflow-hidden rounded-[28px] bg-ink-surface p-1.5" data-lesson-video="iframe">
                    <button type="button" data-video-src="{{ $video->src }}" data-video-title="{{ __('Lesson video') }}"
                        onclick="const f=document.createElement('iframe');f.src=this.dataset.videoSrc+(this.dataset.videoSrc.includes('?')?'&amp;':'?')+'autoplay=1';f.title=this.dataset.videoTitle;f.className='h-full w-full rounded-[22px]';f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.referrerPolicy='strict-origin-when-cross-origin';f.allowFullscreen=true;this.replaceWith(f);"
                        class="flex h-full w-full cursor-pointer flex-col items-center justify-center gap-3 rounded-[22px] text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                        <span class="grid h-16 w-16 place-items-center rounded-full bg-gold text-ink"><x-ui.icon name="play" class="h-7 w-7 rtl-flip" /></span>
                        <span class="text-[16px] font-semibold">{{ __('Play the lesson video') }}</span>
                        <span class="max-w-[46ch] px-6 text-center text-[13.5px] text-white/75">{{ __('The video is hosted by :host. It loads only when you press play.', ['host' => str_contains($video->src, 'vimeo') ? 'Vimeo' : 'YouTube']) }}</span>
                    </button>
                </div>
            @elseif ($video?->type === 'file')
                <div class="frame-gold aspect-video overflow-hidden rounded-[28px] bg-ink-surface p-1.5" data-lesson-video="file">
                    <video src="{{ $video->src }}" controls preload="none" playsinline class="h-full w-full rounded-[22px] bg-ink-surface" aria-label="{{ __('Lesson video') }}"></video>
                </div>
            @endif

            @if ($lesson->tr('content'))
                <div class="card-lift rounded-[28px] px-6 py-8 sm:px-10">
                    <div class="max-w-[68ch] whitespace-pre-line text-[17px] leading-[1.8]">{{ $lesson->tr('content') }}</div>
                </div>
            @endif

            @if (! empty($practice))
                <x-learn.phrase-practice :practice="$practice" />
            @endif
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-8">
            @if ($previous)
                <a href="{{ route('learn.lesson', [$enrollment, $previous]) }}" class="btn-outline inline-flex min-h-[52px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" />{{ __('Previous') }}</a>
            @else <span></span> @endif

            <form method="POST" action="{{ route('learn.complete', [$enrollment, $lesson]) }}">@csrf
                @if ($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                <button type="submit" class="btn-gold inline-flex min-h-[56px] cursor-pointer items-center gap-2 rounded-full px-8 text-[16px] font-semibold {{ $focus }}">
                    @if ($isCompleted)<x-ui.icon name="check" class="h-5 w-5" />@endif
                    {{ $next ? ($isCompleted ? __('Next lesson') : __('Complete & continue')) : __('Complete lesson') }}
                    <x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" />
                </button>
            </form>
        </div>

        <div class="mt-10 grid gap-5 md:grid-cols-2">
            <section class="card-lift flex flex-col gap-3 rounded-[24px] p-6">
                <p class="text-[12px] font-semibold uppercase tracking-[0.1em] text-gold-d">{{ __('Up next') }}</p>
                @if ($hasQuiz)
                    <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="flex min-h-[56px] items-center gap-3 rounded-2xl text-ink no-underline {{ $focus }}">
                        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="star" class="h-5 w-5" /></span>
                        <span class="flex-1"><span class="block font-semibold">{{ __('Take the quiz') }}</span><span class="block text-[13.5px] text-ink2">{{ __('Check what you learned in this lesson.') }}</span></span>
                        <x-ui.icon name="chevron" class="h-4 w-4 text-ink2 rtl:rotate-180" />
                    </a>
                @endif
                @if ($next)
                    @if ($hasQuiz)<hr class="border-line">@endif
                    <div class="flex items-center gap-3">
                        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="play" class="h-5 w-5 rtl-flip" /></span>
                        <span class="flex-1"><span class="block font-semibold">{{ $next->tr('title') }}</span><span class="block text-[13.5px] text-ink2">{{ $next->duration_minutes }} {{ __('min') }}</span></span>
                    </div>
                @elseif (! $hasQuiz)
                    <p class="text-[14px] text-ink2">{{ __('This is the last lesson in the course.') }}</p>
                @endif
            </section>

            @chat
            <section class="wash-gold frame-gold flex flex-col items-start gap-3 rounded-[24px] p-6">
                <p class="text-[12px] font-semibold uppercase tracking-[0.1em] text-gold-d">{{ __('Questions?') }}</p>
                <p class="text-[15px]">{{ __('Ask your tutor in the course chat.') }}</p>
                <a href="{{ route('chat') }}" class="btn-outline mt-auto inline-flex min-h-[44px] items-center gap-2 rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chat" class="h-4 w-4" />{{ __('Open chat') }}</a>
            </section>
            @endchat
        </div>
    </article>
</x-layouts.learner>
