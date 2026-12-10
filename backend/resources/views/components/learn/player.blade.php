@props(['player', 'positionUrl'])
{{-- Lesson player (F-105), both apps. $player is LessonPlayer::payload(): video, chapters, captions (each a DRAFT until a
     person checks it), transcript, vocabulary, materials, review and resume_at.
     D-3: nothing from YouTube or Vimeo loads before the learner presses play, and a child account never gets that
     player (the payload has no video then). Self-hosted files use preload="none"; chapters, the transcript and resume
     work only with them, because controlling a third-party player would mean loading its script up front. --}}
@php
    $video = $player['video'];
    $isFile = $video && $video['type'] === 'file';
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    $transcript = $player['transcript'];
    $draftCaptions = collect($player['captions'])->where('is_draft', true)->pluck('label')->all();
@endphp
<div class="space-y-8" data-lesson-player
    x-data="{
        resumeAt: @js($player['resume_at']),
        positionUrl: @js($positionUrl),
        csrf: @js(csrf_token()),
        cues: @js($transcript['cues'] ?? []),
        current: -1,
        lastSaved: 0,
        started: false,
        video() { return this.$refs.video; },
        save(final = false) {
            const v = this.video(); if (! v || ! this.positionUrl) { return; }
            const seconds = Math.floor(v.currentTime || 0);
            if (! final && Math.abs(seconds - this.lastSaved) < 10) { return; }
            this.lastSaved = seconds;
            const body = JSON.stringify({ seconds, duration: isFinite(v.duration) ? Math.floor(v.duration) : null });
            try { fetch(this.positionUrl, { method: 'PUT', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body }).catch(() => {}); } catch (e) {}
        },
        onPlay() { const v = this.video(); if (! this.started && this.resumeAt > 0 && v.currentTime < 1) { v.currentTime = this.resumeAt; } this.started = true; },
        onTime() { const t = this.video().currentTime; this.current = this.cues.findIndex(c => t >= c.start && t < c.end); this.save(); },
        seek(seconds) { const v = this.video(); if (! v) { return; } this.started = true; v.currentTime = seconds; v.play().catch(() => {}); v.focus(); },
        startOver() { this.resumeAt = 0; this.seek(0); },
        clock(s) { s = Math.floor(s); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }
    }"
    x-on:pagehide.window="save(true)">

    @if ($player['is_demo'])
        <p class="flex items-start gap-2 rounded-2xl border border-dashed border-gold-d/60 bg-gold-t px-4 py-3 text-[14px] text-gold-x" data-demo-lesson>
            <x-ui.icon name="info" class="mt-0.5 h-4 w-4 flex-none" />
            <span><strong>{{ __('DEMO') }}</strong> · {{ __('This is a demo lesson made for testing, with computer voices. It is not checked teaching content.') }}</span>
        </p>
    @endif

    @if ($video && $video['type'] === 'iframe')
        <div class="frame-gold aspect-video overflow-hidden rounded-[28px] bg-ink-surface p-1.5" data-lesson-video="iframe">
            <button type="button" data-video-src="{{ $video['src'] }}" data-video-title="{{ __('Lesson video') }}"
                onclick="const f=document.createElement('iframe');f.src=this.dataset.videoSrc+(this.dataset.videoSrc.includes('?')?'&amp;':'?')+'autoplay=1';f.title=this.dataset.videoTitle;f.className='h-full w-full rounded-[22px]';f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.referrerPolicy='strict-origin-when-cross-origin';f.allowFullscreen=true;this.replaceWith(f);"
                class="flex h-full w-full cursor-pointer flex-col items-center justify-center gap-3 rounded-[22px] text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                <span class="grid h-16 w-16 place-items-center rounded-full bg-gold text-ink"><x-ui.icon name="play" class="h-7 w-7 rtl-flip" /></span>
                <span class="text-[16px] font-semibold">{{ __('Play the lesson video') }}</span>
                <span class="max-w-[46ch] px-6 text-center text-[13.5px] text-white/75">{{ __('The video is hosted by :host. It loads only when you press play.', ['host' => str_contains($video['src'], 'vimeo') ? 'Vimeo' : 'YouTube']) }}</span>
            </button>
        </div>
    @elseif ($isFile)
        <div>
            <div class="frame-gold aspect-video overflow-hidden rounded-[28px] bg-ink-surface p-1.5" data-lesson-video="file">
                <video src="{{ $video['src'] }}" x-ref="video" controls preload="none" playsinline class="h-full w-full rounded-[22px] bg-ink-surface" aria-label="{{ __('Lesson video') }}"
                    x-on:play="onPlay()" x-on:timeupdate="onTime()" x-on:pause="save(true)" x-on:ended="save(true)">
                    @foreach ($player['captions'] as $caption)
                        <track kind="captions" src="{{ $caption['url'] }}" srclang="{{ $caption['locale'] }}" label="{{ $caption['label'] }}{{ $caption['is_draft'] ? ' ('.__('DRAFT').')' : '' }}" @if ($caption['locale'] === app()->getLocale() || ($loop->first && ! collect($player['captions'])->contains('locale', app()->getLocale()))) default @endif>
                    @endforeach
                </video>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13.5px] text-ink2">
                <template x-if="resumeAt > 0 && ! started">
                    <span class="inline-flex flex-wrap items-center gap-2" data-resume>
                        <span x-text="@js(__('Press play to continue from :time.')).replace(':time', clock(resumeAt))"></span>
                        <button type="button" class="min-h-[44px] cursor-pointer font-semibold text-[var(--accent-ink)] underline underline-offset-2 {{ $focus }}" x-on:click="startOver()">{{ __('Start over') }}</button>
                    </span>
                </template>
                @if ($draftCaptions !== [])
                    <span data-captions-draft><x-ui.chip tone="gold" class="me-1">{{ __('DRAFT') }}</x-ui.chip>{{ __('Captions (:languages) are not yet checked by a person.', ['languages' => implode(', ', $draftCaptions)]) }}</span>
                @endif
            </div>
        </div>
    @endif

    @if ($player['chapters'] !== [])
        <section aria-labelledby="chapters-title" class="card-lift rounded-[24px] p-6" data-chapters>
            <h2 id="chapters-title" class="text-[17px] font-semibold">{{ __('Chapters') }}</h2>
            <ol class="mt-3 divide-y divide-line">
                @foreach ($player['chapters'] as $chapter)
                    <li>
                        @if ($isFile)
                            <button type="button" x-on:click="seek({{ $chapter['starts_at'] }})" class="flex min-h-[48px] w-full cursor-pointer items-center gap-4 text-start {{ $focus }}">
                                <span class="w-14 flex-none text-[13.5px] font-semibold tabular-nums text-[var(--accent-ink)]" dir="ltr">{{ $chapter['clock'] }}</span>
                                <span class="flex-1 text-[15px]">{{ $chapter['title'] }}</span>
                            </button>
                        @else
                            <p class="flex min-h-[48px] items-center gap-4"><span class="w-14 flex-none text-[13.5px] tabular-nums text-ink2" dir="ltr">{{ $chapter['clock'] }}</span><span class="flex-1 text-[15px]">{{ $chapter['title'] }}</span></p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($transcript)
        <details class="card-lift group rounded-[24px] p-6" data-transcript>
            <summary class="flex min-h-[44px] cursor-pointer list-none items-center gap-3 {{ $focus }}">
                <h2 class="flex-1 text-[17px] font-semibold">{{ __('Transcript') }}</h2>
                @if ($transcript['is_draft'])<x-ui.chip tone="gold">{{ __('DRAFT') }}</x-ui.chip>@endif
                <x-ui.icon name="chevron" class="h-4 w-4 rotate-90 text-ink2 transition group-open:-rotate-90" />
            </summary>
            @if ($transcript['is_draft'])
                <p class="mt-2 text-[13.5px] text-ink2">{{ __('Made from the captions, which a person has not checked yet.') }}</p>
            @endif
            <ol class="mt-3 space-y-1">
                @foreach ($transcript['cues'] as $i => $cue)
                    <li>
                        @php($isArabic = (bool) preg_match('/\p{Arabic}/u', $cue['text']))
                        @if ($isFile)
                            <button type="button" x-on:click="seek({{ $cue['start'] }})" x-bind:aria-current="current === {{ $i }} ? 'true' : null"
                                x-bind:class="current === {{ $i }} ? 'bg-[var(--accent-t)]' : ''"
                                class="flex min-h-[44px] w-full cursor-pointer items-baseline gap-4 rounded-xl px-2 py-1.5 text-start {{ $focus }}">
                                <span class="w-12 flex-none text-[12.5px] tabular-nums text-ink2" dir="ltr">{{ \App\Support\WebVtt::clock((int) $cue['start']) }}</span>
                                <span class="flex-1 text-[15px] leading-relaxed" @if ($isArabic) lang="ar" dir="rtl" @endif>{{ $cue['text'] }}</span>
                            </button>
                        @else
                            <p class="flex items-baseline gap-4 px-2 py-1.5"><span class="w-12 flex-none text-[12.5px] tabular-nums text-ink2" dir="ltr">{{ \App\Support\WebVtt::clock((int) $cue['start']) }}</span><span class="flex-1 text-[15px] leading-relaxed" @if ($isArabic) lang="ar" dir="rtl" @endif>{{ $cue['text'] }}</span></p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif

    @if ($player['vocabulary'] !== [])
        <section aria-labelledby="vocabulary-title" class="card-lift rounded-[24px] p-6" data-vocabulary>
            <h2 id="vocabulary-title" class="text-[17px] font-semibold">{{ __('Vocabulary') }}</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($player['vocabulary'] as $word)
                    <div class="rounded-2xl bg-paper px-4 py-3">
                        <dt lang="ar" dir="rtl" class="font-arabic text-[24px] font-semibold leading-snug">{{ $word['term_ar'] }}</dt>
                        <dd class="mt-1 text-[14.5px]">@if ($word['transliteration'])<span class="italic text-ink2">{{ $word['transliteration'] }}</span> · @endif{{ $word['meaning'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($player['materials'] !== [])
        <section aria-labelledby="materials-title" class="card-lift rounded-[24px] p-6" data-lesson-materials>
            <h2 id="materials-title" class="text-[17px] font-semibold">{{ __('Materials') }}</h2>
            <ul class="mt-2">
                @foreach ($player['materials'] as $material)
                    <li><a href="{{ $material['url'] }}" target="_blank" rel="noopener" class="flex min-h-[44px] items-center gap-3 text-[14.5px] font-medium text-[var(--accent-ink)] {{ $focus }}"><x-ui.icon name="file" class="h-4 w-4" />{{ $material['title'] }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="flex items-center gap-2 text-[13.5px] text-ink2" data-lesson-review>
        <x-ui.icon name="shield-check" class="h-4 w-4 flex-none" />
        @if ($player['review']['reviewed'])
            <span>{{ __('Reviewed by :name on :date.', ['name' => $player['review']['reviewer'] ?? __('a teacher'), 'date' => \Illuminate\Support\Carbon::parse($player['review']['reviewed_at'])->translatedFormat('j F Y')]) }}</span>
        @else
            <span>{{ __('This lesson has not been reviewed by a teacher yet.') }}</span>
        @endif
    </p>
</div>
