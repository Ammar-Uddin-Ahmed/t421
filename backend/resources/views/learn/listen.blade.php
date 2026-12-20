<x-layouts.learner :title="__('Listen mode')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $withAudio = collect($playlist)->whereNotNull('audio_url')->count();
    @endphp
    {{-- Audio-first mode (F-041): the lesson's reviewed phrases play one after another, hands-free: the Arabic, a pause to
         repeat it aloud, then the meaning. Phrases without a recording are shown for a few seconds instead.
         Without JavaScript every phrase keeps its own audio player. --}}
    <div class="mx-auto max-w-[720px] px-4 pb-20 pt-8 sm:px-8"
         x-data="{
            items: @js($playlist), index: 0, playing: false, showMeaning: false, slow: false, timer: null,
            get current() { return this.items[this.index] ?? null },
            start() { this.playing = true; this.play() },
            pause() { this.playing = false; clearTimeout(this.timer); this.$refs.audio?.pause() },
            toggle() { this.playing ? this.pause() : this.start() },
            go(step) { const was = this.playing; this.pause(); this.index = (this.index + step + this.items.length) % this.items.length; this.showMeaning = false; if (was) { this.start() } },
            play() {
                if (! this.playing || ! this.current) { return }
                this.showMeaning = false;
                const audio = this.$refs.audio;
                if (this.current.audio_url && audio) {
                    audio.src = this.current.audio_url; audio.playbackRate = this.slow ? 0.7 : 1;
                    audio.play().catch(() => this.afterArabic());
                } else {
                    this.timer = setTimeout(() => this.afterArabic(), 3000);
                }
            },
            afterArabic() {
                if (! this.playing) { return }
                this.timer = setTimeout(() => { this.showMeaning = true; this.timer = setTimeout(() => this.next(), 2500) }, 2000);
            },
            next() {
                if (! this.playing) { return }
                if (this.index + 1 >= this.items.length) { this.playing = false; this.showMeaning = true; return }
                this.index++; this.play();
            },
         }"
         x-on:keydown.space.window="if (! ['BUTTON', 'INPUT', 'A'].includes($event.target.tagName)) { $event.preventDefault(); toggle() }">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-medium text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $lesson->tr('title') }}</a>

        <header class="mt-4">
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Hands-free') }}</p>
            <h1 class="mt-2 text-[32px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Listen mode') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('Each phrase plays, then there is a pause for you to say it aloud, then its meaning.') }}</p>
            <p class="mt-2 text-[13.5px] text-ink2" data-testid="listen-audio-count">{{ __(':count of :total phrases have a recording.', ['count' => $withAudio, 'total' => count($playlist)]) }}</p>
        </header>

        @if ($playlist === [])
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6 text-center" data-testid="listen-empty">
                <h2 class="text-[19px] font-semibold">{{ __('No phrases to listen to yet') }}</h2>
                <p class="mt-1 text-[14.5px] text-ink2">{{ __('Phrases appear here once they have been reviewed.') }}</p>
            </section>
        @else
            <section x-cloak class="card-lift mt-6 rounded-[24px] p-6" data-testid="listen-player" aria-labelledby="listen-current">
                <p class="text-[13px] text-ink2" x-text="`{{ __('Phrase') }} ${index + 1} / ${items.length}`"></p>
                <div aria-live="polite">
                    <p id="listen-current" class="mt-2 font-arabic text-[32px] leading-snug" lang="ar" dir="rtl" x-text="current?.text_ar" data-testid="listen-arabic"></p>
                    <p class="text-[14px] text-ink2" dir="ltr" x-show="current?.transliteration" x-text="current?.transliteration"></p>
                    <p class="mt-4 text-[18px] font-medium" x-show="showMeaning" x-text="current?.meaning" data-testid="listen-meaning"></p>
                </div>
                <p class="mt-3 text-[13px] text-ink2" x-show="current && ! current.audio_url">{{ __('No audio yet') }}</p>
                <audio x-ref="audio" preload="none" x-on:ended="afterArabic()"></audio>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <button type="button" x-on:click="go(-1)" class="btn-outline inline-flex min-h-[48px] min-w-[48px] items-center justify-center rounded-full px-4 {{ $focus }}" aria-label="{{ __('Previous phrase') }}"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" /></button>
                    <button type="button" x-on:click="toggle()" class="btn-gold inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[15px] font-semibold {{ $focus }}" data-testid="listen-toggle" x-bind:aria-pressed="playing.toString()">
                        <x-ui.icon name="play" class="h-5 w-5 rtl-flip" x-show="! playing" /><x-ui.icon name="pause" class="h-5 w-5" x-show="playing" /><span x-text="playing ? @js(__('Pause')) : @js(__('Play all'))"></span>
                    </button>
                    <button type="button" x-on:click="go(1)" class="btn-outline inline-flex min-h-[48px] min-w-[48px] items-center justify-center rounded-full px-4 {{ $focus }}" aria-label="{{ __('Next phrase') }}" data-testid="listen-next"><x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></button>
                    <label class="ms-auto inline-flex min-h-[48px] cursor-pointer items-center gap-2 text-[14.5px]"><input type="checkbox" x-model="slow" class="h-5 w-5 accent-[var(--accent)]">{{ __('Slower') }}</label>
                </div>
                <p class="mt-3 text-[12.5px] text-ink2">{{ __('Tip: press Space to play or pause.') }}</p>
            </section>

            <section class="mt-8" aria-labelledby="listen-all">
                <h2 id="listen-all" class="text-[17px] font-semibold">{{ __('All phrases') }}</h2>
                <ol class="mt-3 flex flex-col gap-3" data-testid="listen-list">
                    @foreach ($playlist as $i => $item)
                        <li class="rounded-2xl bg-card p-4 shadow-[inset_0_0_0_1px_var(--line)]">
                            <p class="font-arabic text-[22px] leading-snug" lang="ar" dir="rtl">{{ $item['text_ar'] }}</p>
                            <p class="text-[14.5px] text-ink2">{{ $item['meaning'] }}</p>
                            @if ($item['audio_url'])<audio controls preload="none" src="{{ $item['audio_url'] }}" class="mt-2 w-full" aria-label="{{ __('Listen') }}: {{ $item['meaning'] }}"></audio>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</x-layouts.learner>
