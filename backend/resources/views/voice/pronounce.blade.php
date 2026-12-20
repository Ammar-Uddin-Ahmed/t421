<x-layouts.app :title="__('Pronunciation practice')">
    {{-- F-036 say a reviewed phrase and see which words were heard; F-116 read aloud with a voice on this device;
         F-020 repeat after: hear the phrase, say it, hear yourself. Repeat-after recordings never leave the device, so
         child accounts can use it. The "young voice" is a computer voice pitched higher, off by default. --}}
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    <x-speech.script />
    <div class="mx-auto max-w-[860px] space-y-6 px-4 py-10 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('Pronunciation practice') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('Listen, repeat, and record the phrases from your lessons.') }}</p>
            </div>
            <a href="{{ route('voice.recite') }}" class="text-[14px] font-semibold {{ $focus }}">{{ __('Recite and check') }}</a>
        </div>

        <x-speech.voice-command :status="$status" />
        <x-speech.consent :status="$status" />

        @if ($phrases === [])
            <p class="rounded-2xl border border-line p-5 text-[15px]">{{ __('Phrases from your lessons appear here once you are enrolled in a course with speaking practice.') }}</p>
        @else
        <section aria-labelledby="phrase-heading" class="card-lift rounded-2xl p-5"
            x-data="{ phrases: @js($phrases), index: 0, young: false, rec: null, busy: false, error: '', message: '', localUrl: null, ttsReady: false,
                canRecord: @js($status['can_record']), canCheck: @js($status['can_check']),
                get phrase() { return this.phrases[this.index]; },
                init() { const ready = () => { this.ttsReady = window.LisanVoice.canSpeak('ar'); }; ready(); if ('speechSynthesis' in window) { window.speechSynthesis.addEventListener('voiceschanged', ready); } },
                move(step) { this.index = (this.index + step + this.phrases.length) % this.phrases.length; this.localUrl = null; this.message = ''; this.error = ''; },
                listen() { const el = this.$refs.model; if (el) { el.currentTime = 0; return new Promise((resolve) => { el.onended = resolve; el.onerror = resolve; el.play().catch(resolve); }); } return this.readAloud(); },
                readAloud() { return window.LisanVoice.speak(this.phrase.text_ar, 'ar', { pitch: this.young ? 1.6 : 1, rate: 0.85 }); },
                async repeatAfter() {
                    if (! window.LisanVoice.supported()) { this.error = @js(__('This browser cannot record audio.')); return; }
                    this.error = ''; this.message = @js(__('Listen…'));
                    if (this.young || ! this.phrase.audio_url) { await this.readAloud(); } else { await this.listen(); }
                    try {
                        const r = await window.LisanVoice.start(); this.message = @js(__('Now you say it…'));
                        await new Promise((resolve) => setTimeout(resolve, 3500));
                        const done = await r.stop(); this.localUrl = URL.createObjectURL(done.blob);
                        this.message = @js(__('Hear yourself. This recording stays on this device.'));
                        this.$nextTick(() => this.$refs.mine && this.$refs.mine.play().catch(() => {}));
                    } catch (e) { this.error = @js(__('The microphone is not available.')); this.message = ''; }
                },
                async toggle() {
                    if (! this.rec) {
                        if (! window.LisanVoice.supported()) { this.error = @js(__('This browser cannot record audio.')); return; }
                        try { this.rec = await window.LisanVoice.start(); this.message = @js(__('Recording… press Stop when you have finished.')); } catch (e) { this.error = @js(__('The microphone is not available.')); }
                        return;
                    }
                    const r = await this.rec.stop(); this.rec = null;
                    if (! this.canRecord) { this.localUrl = URL.createObjectURL(r.blob); this.message = @js(__('Listen to yourself. This recording stays on this device.')); return; }
                    this.busy = true; this.message = this.canCheck ? @js(__('Checking your words…')) : @js(__('Saving…'));
                    try {
                        const f = new FormData();
                        f.append('audio', r.blob, 'phrase.' + window.LisanVoice.extension(r.type));
                        f.append('kind', 'phrase'); f.append('phrase_variant_id', this.phrase.variant_id); f.append('duration_ms', r.ms); f.append('check', this.canCheck ? 1 : 0);
                        const res = await window.LisanVoice.post(@js(route('web.voice.store')), f);
                        window.location.href = window.location.pathname + '#recording-' + res.data.id; window.location.reload();
                    } catch (e) { this.error = e.message; this.message = ''; } finally { this.busy = false; }
                } }"
            x-on:lisan-voice.window="$event.detail === 'next' ? move(1) : ($event.detail === 'repeat' ? listen() : null)">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="phrase-heading" class="text-[20px] font-semibold" x-text="phrase.lesson"></h2>
                <span class="text-[14px] tabular-nums text-ink2" x-text="@js(__('Phrase :n of :m')).replace(':n', index + 1).replace(':m', phrases.length)"></span>
            </div>
            <div class="mt-3 rounded-[14px] bg-gold-t px-4 py-6 text-center" aria-live="polite">
                <p lang="ar" dir="rtl" class="font-arabic text-[clamp(32px,6vw,52px)] font-semibold leading-[1.4]" data-testid="voice-phrase" x-text="phrase.text_ar"></p>
                <p class="text-[16px] italic text-gold-d" x-show="phrase.transliteration" x-text="phrase.transliteration"></p>
                <p class="text-[17px] font-semibold" x-text="phrase.meaning"></p>
            </div>
            <template x-if="phrase.audio_url"><audio x-ref="model" x-bind:src="phrase.audio_url" preload="none"></audio></template>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                <button type="button" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-show="phrase.audio_url" x-on:click="listen()"><x-ui.icon name="speaker" class="h-5 w-5" />{{ __('Listen') }}</button>
                <button type="button" data-testid="voice-read-aloud" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-show="ttsReady" x-on:click="readAloud()"><x-ui.icon name="speaker" class="h-5 w-5" />{{ __('Read aloud (computer voice)') }}</button>
                <button type="button" data-testid="voice-repeat-after" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-on:click="repeatAfter()" x-show="phrase.audio_url || ttsReady">{{ __('Repeat after') }}</button>
                <button type="button" data-testid="voice-record" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold {{ $focus }}" x-bind:class="rec ? 'bg-bad text-white' : 'btn-gold'" x-bind:aria-pressed="rec ? 'true' : 'false'" x-bind:disabled="busy" x-on:click="toggle()">
                    <x-ui.icon name="mic" class="h-5 w-5" /><span x-text="rec ? @js(__('Stop')) : (canRecord ? @js(__('Record')) : @js(__('Record on this device')))">{{ __('Record') }}</span>
                </button>
            </div>
            <label class="mt-3 flex items-center justify-center gap-2 text-[14px]" x-show="ttsReady">
                <input type="checkbox" x-model="young" class="h-5 w-5"> {{ __('Young voice for repeat-after (computer voice, pitched higher)') }}
            </label>
            <p class="mt-3 text-center text-[13.5px] text-ink2" x-show="! ttsReady">{{ __('Read aloud needs an Arabic voice installed on this device.') }}</p>
            <p class="mt-2 text-center text-[14px] text-ink2" role="status" aria-live="polite" x-text="message"></p>
            <template x-if="localUrl"><div class="mt-2 text-center"><audio x-ref="mine" controls x-bind:src="localUrl" class="mx-auto max-w-full"></audio></div></template>
            <p class="mt-2 text-center text-[14px] text-bad" role="alert" x-show="error" x-text="error"></p>

            <div class="mt-4 flex justify-between gap-3">
                <button type="button" class="inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold {{ $focus }}" x-on:click="move(-1)">{{ __('Previous phrase') }}</button>
                <button type="button" class="inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold {{ $focus }}" x-on:click="move(1)">{{ __('Next phrase') }}</button>
            </div>
        </section>
        @endif

        <section aria-labelledby="mine-heading">
            <h2 id="mine-heading" class="text-[20px] font-semibold">{{ __('Your recordings') }}</h2>
            <div class="mt-3 space-y-4">
                @forelse ($recordings as $recording)
                    <x-speech.recording-card :recording="$recording" :status="$status" />
                @empty
                    <p class="text-[14.5px] text-ink2">{{ __('No recordings yet.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
