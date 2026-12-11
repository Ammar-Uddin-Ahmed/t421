<x-layouts.learner :title="$lesson->tr('title')">
    @php
        $isQuran = $course->track->isQuran();
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $card = 'card-lift rounded-2xl p-[22px]';
        $sideButton = 'inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full px-5 text-[15px] font-semibold no-underline';
        // Lesson notes are one plain-text field. For display only, each line is sorted into a block: the demo notice, numbered
        // steps (kept together as one list), short "Label:" lines, the goal, the first plain line as the notes' heading, and
        // paragraphs. The text itself is shown exactly as written.
        $noteBlocks = [];
        $seenHeading = false;
        foreach (preg_split('/\R/', (string) $lesson->tr('content')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(\d+)[.)]\s+(.*)$/u', $line, $m)) {
                $last = array_key_last($noteBlocks);
                if ($last !== null && $noteBlocks[$last]['type'] === 'list') {
                    $noteBlocks[$last]['items'][] = $m[2];
                } else {
                    $noteBlocks[] = ['type' => 'list', 'start' => (int) $m[1], 'items' => [$m[2]]];
                }
                continue;
            }
            $type = match (true) {
                (bool) preg_match('/^demo content\b/iu', $line) => 'demo',
                (bool) preg_match('/^goal\s*:/iu', $line) => 'goal',
                str_ends_with($line, ':') && mb_strlen($line) <= 60 => 'label',
                ! $seenHeading && mb_strlen($line) <= 80 => 'heading',
                default => 'text',
            };
            $seenHeading = $seenHeading || $type !== 'demo';
            $noteBlocks[] = ['type' => $type, 'text' => $line];
        }
    @endphp
    {{-- Lesson (design v5, lesson redesign): a slim context bar, a header, then two columns. Main: the video, the lesson notes,
         phrase practice and word by word. Sidebar (sticky from 900px): lesson actions, up next and questions. Below 900px the
         sidebar follows the main column. No Quran text, Bismillah or translation is typed here: religious text may only come
         from the imported Tanzil data, and no word-by-word source exists yet. --}}
    <div class="border-b border-line bg-card/80 backdrop-blur">
        <div class="mx-auto flex max-w-[1180px] items-center gap-4 px-5 py-3">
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

    <article class="mx-auto max-w-[1180px] px-5 pb-14 pt-7">
        <header>
            <p class="text-[14px] font-semibold text-gold-d">{{ $lesson->module->tr('title') }}</p>
            <h1 class="mt-1 text-[clamp(26px,4vw,38px)] font-semibold leading-[1.15] tracking-[-0.01em]">{{ $lesson->tr('title') }}</h1>
            <p class="mt-1.5 inline-flex items-center gap-1.5 text-[14px] text-ink2"><x-ui.icon name="play" class="h-4 w-4 text-gold-d rtl-flip" />{{ $lesson->duration_minutes }} {{ __('min') }}</p>
            {{-- F-113: learning objectives of this lesson. --}}
            @if ($lesson->objectives() !== [])
                <div class="mt-3" data-testid="lesson-objectives">
                    <p class="text-[13.5px] font-semibold text-ink2">{{ __('In this lesson you will:') }}</p>
                    <ul class="mt-1 list-disc ps-5 text-[15px]">
                        @foreach ($lesson->objectives() as $objective)
                            <li>{{ $objective }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </header>

        <div class="mt-[22px] grid items-start gap-6 min-[900px]:grid-cols-[minmax(0,1fr)_340px]">
            <div class="grid min-w-0 gap-5">
                {{-- D-3: nothing loads before a click. A YouTube or Vimeo player is created only when the learner presses
                     play, and child accounts never get one (VideoEmbed::forViewer). Self-hosted files use preload="none". --}}
                @php($video = \App\Support\VideoEmbed::forViewer($lesson->video_url, auth()->user()))
                @php($canSeek = $video && $video->type === 'file')
                {{-- F-105 lesson player: chapters seek the self-hosted video, captions are WebVTT tracks, and the place reached
                     is saved (on pause, every 15 seconds and at the end) so the video resumes there. --}}
                <div class="grid min-w-0 gap-5" data-testid="lesson-player"
                    x-data="{
                        resume: {{ (int) ($player['resume_seconds'] ?? 0) }}, last: -10, url: @js(route('learn.position', [$enrollment, $lesson])),
                        video() { return this.$root.querySelector('video') },
                        seek(seconds) { const v = this.video(); if (! v) return; v.currentTime = seconds; v.play().catch(() => {}); v.focus(); },
                        save() {
                            const v = this.video(); if (! v) return;
                            const at = v.ended ? 0 : Math.floor(v.currentTime);
                            if (! v.ended && Math.abs(at - this.last) < 5) return;
                            this.last = at;
                            fetch(this.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' }, body: JSON.stringify({ position_seconds: at }) }).catch(() => {});
                        },
                    }">
                @if ($video)
                    <section class="overflow-hidden rounded-2xl bg-ink-surface text-white" aria-label="{{ __('Lesson video') }}" data-lesson-video="{{ $video->type }}">
                        <p class="truncate px-4 py-2.5 text-[13px] text-white/85">{{ $course->track->tr('name') }} · {{ $course->tr('title') }}</p>
                        @if ($video->type === 'iframe')
                            <div class="aspect-video">
                                <button type="button" data-video-src="{{ $video->src }}" data-video-title="{{ __('Lesson video') }}"
                                    onclick="const f=document.createElement('iframe');f.src=this.dataset.videoSrc+(this.dataset.videoSrc.includes('?')?'&amp;':'?')+'autoplay=1';f.title=this.dataset.videoTitle;f.className='block h-full w-full';f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.referrerPolicy='strict-origin-when-cross-origin';f.allowFullscreen=true;this.replaceWith(f);"
                                    class="flex h-full w-full cursor-pointer flex-col items-center justify-center gap-3 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold">
                                    <span class="grid h-16 w-16 place-items-center rounded-full bg-gold text-ink"><x-ui.icon name="play" class="h-7 w-7 rtl-flip" /></span>
                                    <span class="text-[16px] font-semibold">{{ __('Play the lesson video') }}</span>
                                    <span class="max-w-[46ch] px-6 text-center text-[13.5px] text-white/75">{{ __('The video is hosted by :host. It loads only when you press play.', ['host' => str_contains($video->src, 'vimeo') ? 'Vimeo' : 'YouTube']) }}</span>
                                </button>
                            </div>
                        @else
                            <video src="{{ $video->src }}" controls preload="none" playsinline class="block aspect-video w-full bg-ink-surface" aria-label="{{ __('Lesson video') }}"
                                x-on:loadedmetadata.once="if (resume > 0 && $el.currentTime < 1) $el.currentTime = resume"
                                x-on:pause="save()" x-on:ended="save()" x-on:timeupdate.throttle.15000ms="save()">@foreach ($player['captions'] ?? [] as $caption)
                                <track kind="captions" srclang="{{ $caption['lang'] }}" label="{{ $caption['label'] }}" src="{{ $caption['url'] }}" @if ($caption['lang'] === app()->getLocale()) default @endif>@endforeach
                            </video>
                        @endif
                    </section>
                @endif

                @if (! empty($player['chapters']))
                    <section class="{{ $card }}" aria-labelledby="lesson-chapters-title" data-testid="lesson-chapters">
                        <h2 id="lesson-chapters-title" class="text-[18px] font-semibold">{{ __('Chapters') }}</h2>
                        @unless ($canSeek)
                            <p class="mt-1 text-[13.5px] text-ink2">{{ __('Use these times in the video player.') }}</p>
                        @endunless
                        <ol class="mt-3 grid gap-1">
                            @foreach ($player['chapters'] as $chapter)
                                @php($time = $chapter['start_seconds'] >= 3600 ? gmdate('G:i:s', $chapter['start_seconds']) : gmdate('i:s', $chapter['start_seconds']))
                                <li>
                                    @if ($canSeek)
                                        <button type="button" x-on:click="seek({{ $chapter['start_seconds'] }})" data-seek="{{ $chapter['start_seconds'] }}"
                                            class="flex min-h-[44px] w-full cursor-pointer items-center gap-3 rounded-xl px-2 text-start hover:bg-sunk {{ $focus }}">
                                            <span class="w-14 flex-none text-[13.5px] font-semibold tabular-nums text-gold-d" dir="ltr">{{ $time }}</span>
                                            <span class="min-w-0 flex-1 text-[15px]">{{ $chapter['title'] }}</span>
                                            <span class="sr-only">{{ __('Play from :time', ['time' => $time]) }}</span>
                                        </button>
                                    @else
                                        <span class="flex min-h-[44px] items-center gap-3 px-2">
                                            <span class="w-14 flex-none text-[13.5px] font-semibold tabular-nums text-gold-d" dir="ltr">{{ $time }}</span>
                                            <span class="min-w-0 flex-1 text-[15px]">{{ $chapter['title'] }}</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
                </div>

                @if ($lesson->tr('transcript'))
                    <section class="{{ $card }}" aria-labelledby="lesson-transcript-title" data-testid="lesson-transcript">
                        <details open class="group">
                            <summary class="cursor-pointer list-none rounded-lg {{ $focus }}">
                                <span class="mb-3 inline-flex items-center gap-2 text-[13px] font-semibold text-gold-d">
                                    <x-ui.icon name="play" class="h-4 w-4" />
                                    {{ __('Video transcript') }}
                                    <x-ui.icon name="chevron" class="h-4 w-4 rotate-90 group-open:-rotate-90" />
                                </span>
                                <h2 id="lesson-transcript-title" class="text-[18px] font-semibold">{{ __('What is explained in this video') }}</h2>
                            </summary>
                            <div class="mt-3 max-w-[68ch] whitespace-pre-line text-[16px] leading-[1.7] text-ink2">{{ $lesson->tr('transcript') }}</div>
                        </details>
                    </section>
                @elseif ($lesson->tr('content'))
                    <section class="{{ $card }}" aria-labelledby="lesson-notes-title">
                        @foreach ($noteBlocks as $block)
                            @if ($block['type'] === 'demo')
                                <p class="mb-3.5 rounded-[10px] border border-dashed border-gold bg-gold-t px-3 py-2 text-[13px] text-gold-x">{{ $block['text'] }}</p>
                            @endif
                        @endforeach
                        <h2 id="lesson-notes-title" class="text-[18px] font-semibold">{{ __('Lesson notes') }}</h2>
                        <div class="mt-3 max-w-[68ch] text-[16px] leading-[1.7]">
                            @foreach ($noteBlocks as $block)
                                @switch($block['type'])
                                    @case('demo') @break
                                    @case('heading')
                                        <h3 class="mb-1 text-[16px] font-semibold">{{ $block['text'] }}</h3>
                                        @break
                                    @case('goal')
                                        <p class="text-ink2">{{ $block['text'] }}</p>
                                        @break
                                    @case('label')
                                        <p class="mt-3.5 font-semibold">{{ $block['text'] }}</p>
                                        @break
                                    @case('list')
                                        <ol start="{{ $block['start'] }}" class="mt-2 list-decimal space-y-1 ps-5 text-ink2 marker:text-gold-d">
                                            @foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach
                                        </ol>
                                        @break
                                    @default
                                        <p class="mt-2">{{ $block['text'] }}</p>
                                @endswitch
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (! empty($practice))
                    <x-learn.phrase-practice :practice="$practice" layout="lesson" />
                @endif
            </div>

            <aside class="grid gap-4 min-[900px]:sticky min-[900px]:top-[94px]" aria-label="{{ __('Lesson actions') }}">
                <section class="{{ $card }}">
                    @if ($quizPending)
                        {{-- LessonGate: the lesson cannot be completed, and later lessons stay locked, until the quiz is submitted. --}}
                        <div class="flex flex-col gap-2.5" data-testid="quiz-gate">
                            <p class="mb-1 flex items-start gap-2 text-[13.5px] text-ink2"><x-ui.icon name="lock" class="mt-0.5 h-4 w-4 flex-none" />{{ __('Take the quiz to complete this lesson.') }}</p>
                            <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="{{ $sideButton }} bg-[var(--accent-d)] text-white {{ $focus }}">
                                <x-ui.icon name="star" class="h-5 w-5 text-gold" />{{ __('Take the quiz') }}
                            </a>
                            <button type="button" disabled aria-disabled="true" class="{{ $sideButton }} cursor-not-allowed border border-line2 bg-sunk text-ink2">
                                {{ $next ? __('Complete & continue') : __('Complete lesson') }}
                            </button>
                        </div>
                    @else
                        <form method="POST" action="{{ route('learn.complete', [$enrollment, $lesson]) }}">@csrf
                            @if ($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                            <button type="submit" class="btn-gold {{ $sideButton }} cursor-pointer {{ $focus }}">
                                @if ($isCompleted)<x-ui.icon name="check" class="h-5 w-5" />@endif
                                {{ $next ? ($isCompleted ? __('Next lesson') : __('Complete & continue')) : __('Complete lesson') }}
                                <x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" />
                            </button>
                        </form>
                    @endif
                    @if ($previous)
                        <a href="{{ route('learn.lesson', [$enrollment, $previous]) }}" class="btn-outline {{ $sideButton }} mt-2.5 {{ $focus }}"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" />{{ __('Previous') }}</a>
                    @endif
                </section>

                <section class="{{ $card }} flex flex-col" aria-labelledby="up-next-title">
                    <h2 id="up-next-title" class="mb-1 text-[18px] font-semibold">{{ __('Up next') }}</h2>
                    @if ($hasQuiz)
                        <a href="{{ route('learn.quiz', [$enrollment, $lesson]) }}" class="flex min-h-[60px] items-center gap-3 rounded-xl py-3 text-ink no-underline {{ $focus }}">
                            <span class="grid h-[38px] w-[38px] flex-none place-items-center rounded-[10px] bg-gold-t text-gold-x"><x-ui.icon name="star" class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold">{{ __('Take the quiz') }}</span><span class="block text-[13px] text-ink2">{{ __('Check what you learned in this lesson.') }}</span></span>
                            <x-ui.icon name="chevron" class="h-4 w-4 flex-none text-ink2 rtl:rotate-180" />
                        </a>
                    @endif
                    @if ($hasGame)
                        @if ($hasQuiz)<hr class="border-line">@endif
                        <a href="{{ route('learn.game', [$enrollment, $lesson]) }}" class="flex min-h-[60px] items-center gap-3 rounded-xl py-3 text-ink no-underline {{ $focus }}" data-testid="game-link">
                            <span class="grid h-[38px] w-[38px] flex-none place-items-center rounded-[10px] bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="grid" class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold">{{ __('Play word match') }}</span><span class="block text-[13px] text-ink2">{{ __('Match each phrase with its meaning.') }}</span></span>
                            <x-ui.icon name="chevron" class="h-4 w-4 flex-none text-ink2 rtl:rotate-180" />
                        </a>
                    @endif
                    @if ($practice)
                        @if ($hasQuiz || $hasGame)<hr class="border-line">@endif
                        <a href="{{ route('learn.listen', [$enrollment, $lesson]) }}" class="flex min-h-[60px] items-center gap-3 rounded-xl py-3 text-ink no-underline {{ $focus }}" data-testid="listen-link">
                            <span class="grid h-[38px] w-[38px] flex-none place-items-center rounded-[10px] bg-gold-t text-gold-x"><x-ui.icon name="speaker" class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold">{{ __('Listen mode') }}</span><span class="block text-[13px] text-ink2">{{ __('Hear every phrase hands-free.') }}</span></span>
                            <x-ui.icon name="chevron" class="h-4 w-4 flex-none text-ink2 rtl:rotate-180" />
                        </a>
                    @endif
                    @if ($next)
                        @if ($hasQuiz || $hasGame || $practice)<hr class="border-line">@endif
                        <div class="flex min-h-[60px] items-center gap-3 py-3">
                            <span class="grid h-[38px] w-[38px] flex-none place-items-center rounded-[10px] bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="play" class="h-5 w-5 rtl-flip" /></span>
                            <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold">{{ $next->tr('title') }}</span><span class="block text-[13px] text-ink2">{{ $next->duration_minutes }} {{ __('min') }}</span></span>
                        </div>
                    @elseif (! $hasQuiz && ! $hasGame && ! $practice)
                        <p class="text-[14px] text-ink2">{{ __('This is the last lesson in the course.') }}</p>
                    @endif
                </section>

                @if (count($player['playlist'] ?? []) > 1)
                    {{-- F-105 playlist: every lesson of the course in order. Locked lessons (LessonGate) show only their title. --}}
                    <nav class="{{ $card }}" aria-labelledby="playlist-title" data-testid="lesson-playlist">
                        <h2 id="playlist-title" class="mb-2 text-[18px] font-semibold">{{ __('Course playlist') }}</h2>
                        <ol class="grid max-h-[360px] gap-0.5 overflow-y-auto">
                            @foreach ($player['playlist'] as $item)
                                <li>
                                    @if ($item['locked'])
                                        <span class="flex min-h-[44px] items-center gap-2.5 px-2 text-[14px] text-ink2">
                                            <x-ui.icon name="lock" class="h-4 w-4 flex-none" /><span class="min-w-0 flex-1">{{ $item['title'] }}</span><span class="sr-only">{{ __('Locked') }}</span>
                                        </span>
                                    @else
                                        <a href="{{ route('learn.lesson', [$enrollment, $item['id']]) }}" @if ($item['current']) aria-current="page" @endif
                                            class="flex min-h-[44px] items-center gap-2.5 rounded-xl px-2 text-[14px] no-underline {{ $item['current'] ? 'bg-[var(--accent-t)] font-semibold text-[var(--accent-ink)]' : 'text-ink hover:bg-sunk' }} {{ $focus }}">
                                            @if ($item['completed'])
                                                <x-ui.icon name="check" class="h-4 w-4 flex-none text-gold-d" /><span class="sr-only">{{ __('Completed') }}</span>
                                            @else
                                                <x-ui.icon name="play" class="h-4 w-4 flex-none rtl-flip" />
                                            @endif
                                            <span class="min-w-0 flex-1">{{ $item['title'] }}</span>
                                            <span class="flex-none text-[12.5px] tabular-nums text-ink2">{{ $item['duration_minutes'] }} {{ __('min') }}</span>
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                @chat
                <section class="{{ $card }} !bg-gold-t" aria-labelledby="questions-title">
                    <h2 id="questions-title" class="text-[18px] font-semibold">{{ __('Questions?') }}</h2>
                    <p class="mt-1.5 text-[14px] text-ink2">{{ __('Ask your tutor in the course chat.') }}</p>
                    <a href="{{ route('chat') }}" class="btn-outline mt-3.5 inline-flex min-h-[44px] items-center gap-2 rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chat" class="h-4 w-4" />{{ __('Open chat') }}</a>
                </section>
                @endchat
            </aside>
        </div>
    </article>
</x-layouts.learner>
