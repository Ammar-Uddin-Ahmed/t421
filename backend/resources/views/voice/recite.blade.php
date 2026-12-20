<x-layouts.app :title="__('Recite and check')">
    {{-- F-016 record and send to the teacher, F-017 wrong, skipped and extra words after each recording, F-018 as
         recitation accuracy only (never tajweed: the teacher scores tajweed), F-022 find a verse by voice. Quran text
         comes only from the imported Tanzil text and is never read aloud by a computer voice. --}}
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    <x-speech.script />
    <div class="mx-auto max-w-[860px] space-y-6 px-4 py-10 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('Recite and check') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('Choose the verses, record your recitation, see which words were heard, and send it to your teacher for tajweed feedback.') }}</p>
            </div>
            <a href="{{ route('voice.pronounce') }}" class="text-[14px] font-semibold {{ $focus }}">{{ __('Pronunciation practice') }}</a>
        </div>

        <x-speech.voice-command :status="$status" />
        <x-speech.consent :status="$status" />

        <section aria-labelledby="recite-heading" class="card-lift rounded-2xl p-5"
            x-data="{ surah: 1, from: 1, to: 1, ayat: null, error: '', message: '', rec: null, busy: false, localUrl: null,
                canRecord: @js($status['can_record']), canCheck: @js($status['can_check']),
                async load() {
                    this.error = ''; this.ayat = null;
                    try { this.ayat = (await window.LisanVoice.get(@js(route('web.voice.ayat')) + '?surah=' + this.surah + '&from=' + this.from + '&to=' + this.to)).data; }
                    catch (e) { this.error = e.message; }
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
                        f.append('audio', r.blob, 'recitation.' + window.LisanVoice.extension(r.type));
                        f.append('kind', 'recitation'); f.append('surah', this.surah); f.append('ayah_from', this.from); f.append('ayah_to', this.to);
                        f.append('duration_ms', r.ms); f.append('check', this.canCheck ? 1 : 0);
                        const res = await window.LisanVoice.post(@js(route('web.voice.store')), f);
                        window.location.href = window.location.pathname + '#recording-' + res.data.id; window.location.reload();
                    } catch (e) { this.error = e.message; this.message = ''; } finally { this.busy = false; }
                } }"
            x-on:lisan-search-pick.window="surah = $event.detail.surah; from = $event.detail.ayah; to = $event.detail.ayah; load()">
            <h2 id="recite-heading" class="text-[20px] font-semibold">{{ __('Choose the verses') }}</h2>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <label class="text-[14px] font-semibold">{{ __('Surah') }}<input type="number" min="1" max="114" x-model.number="surah" class="mt-1 block min-h-[44px] w-24 rounded-xl border-0 bg-card px-3 shadow-[inset_0_0_0_1.5px_var(--line2)]"></label>
                <label class="text-[14px] font-semibold">{{ __('From verse') }}<input type="number" min="1" x-model.number="from" x-on:change="if (to < from) to = from" class="mt-1 block min-h-[44px] w-24 rounded-xl border-0 bg-card px-3 shadow-[inset_0_0_0_1.5px_var(--line2)]"></label>
                <label class="text-[14px] font-semibold">{{ __('To verse') }}<input type="number" min="1" x-model.number="to" class="mt-1 block min-h-[44px] w-24 rounded-xl border-0 bg-card px-3 shadow-[inset_0_0_0_1.5px_var(--line2)]"></label>
                <button type="button" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-on:click="load()">{{ __('Show the verses') }}</button>
            </div>

            <template x-if="ayat">
                <div class="mt-4">
                    <p lang="ar" dir="rtl" class="rounded-xl bg-gold-t p-4 font-arabic text-[26px] leading-[2]" data-testid="voice-ayat" x-text="ayat.text"></p>
                    <p class="mt-1 text-[12.5px] text-ink2" x-text="ayat.credit"></p>
                    <template x-if="ayat.reciter">
                        <div class="mt-3" data-testid="voice-reciter">
                            <p class="text-[13px] font-semibold text-ink2"><span>{{ __('Compare with the reciter') }}</span>: <span x-text="ayat.reciter.reciter"></span></p>
                            <audio controls preload="none" x-bind:src="ayat.reciter.url" class="mt-1 max-w-full"></audio>
                        </div>
                    </template>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button type="button" data-testid="voice-record" class="inline-flex min-h-[52px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold {{ $focus }}" x-bind:class="rec ? 'bg-bad text-white' : 'btn-gold'" x-bind:aria-pressed="rec ? 'true' : 'false'" x-bind:disabled="busy" x-on:click="toggle()">
                            <x-ui.icon name="mic" class="h-5 w-5" /><span x-text="rec ? @js(__('Stop')) : @js(__('Record'))">{{ __('Record') }}</span>
                        </button>
                        <p class="text-[14px] text-ink2" role="status" aria-live="polite" x-text="message"></p>
                    </div>
                    <template x-if="localUrl"><audio controls x-bind:src="localUrl" class="mt-3 max-w-full"></audio></template>
                </div>
            </template>
            <p class="mt-3 text-[14px] text-bad" role="alert" x-show="error" x-text="error"></p>
        </section>

        @if (($status['voice_commands'] ?? false) && $status['can_check'])
            <section aria-labelledby="search-heading" class="card-lift rounded-2xl p-5" data-testid="voice-search"
                x-data="{ rec: null, busy: false, error: '', transcript: '', results: null,
                    async toggle() {
                        if (! this.rec) { try { this.rec = await window.LisanVoice.start(); } catch (e) { this.error = @js(__('The microphone is not available.')); } return; }
                        const r = await this.rec.stop(); this.rec = null; this.busy = true; this.error = '';
                        try {
                            const f = new FormData(); f.append('audio', r.blob, 'search.' + window.LisanVoice.extension(r.type));
                            const { data } = await window.LisanVoice.post(@js(route('web.voice.search')), f);
                            this.transcript = data.transcript; this.results = data.results;
                        } catch (e) { this.error = e.message; } finally { this.busy = false; }
                    } }">
                <h2 id="search-heading" class="text-[20px] font-semibold">{{ __('Find a verse by voice') }}</h2>
                <p class="mt-1 text-[14px] text-ink2">{{ __('Recite a few words; we look for them in the Quran text.') }}</p>
                <button type="button" class="btn-outline mt-3 inline-flex min-h-[44px] items-center gap-2 rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-bind:aria-pressed="rec ? 'true' : 'false'" x-bind:disabled="busy" x-on:click="toggle()">
                    <x-ui.icon name="mic" class="h-4 w-4" /><span x-text="rec ? @js(__('Stop and search')) : @js(__('Search by voice'))">{{ __('Search by voice') }}</span>
                </button>
                <p class="mt-2 text-[14px] text-bad" role="alert" x-show="error" x-text="error"></p>
                <div aria-live="polite">
                    <template x-if="results !== null">
                        <div class="mt-3">
                            <p class="text-[13.5px] text-ink2"><span>{{ __('Heard:') }}</span> <span lang="ar" dir="rtl" x-text="transcript"></span></p>
                            <p class="mt-2 text-[14px]" x-show="results.length === 0">{{ __('No verse found. Try again with a few more words.') }}</p>
                            <ul class="mt-2 space-y-2">
                                <template x-for="hit in results" :key="hit.surah + ':' + hit.ayah">
                                    <li class="rounded-xl border border-line p-3" data-testid="voice-search-result">
                                        <p class="text-[13px] font-semibold"><bdi x-text="hit.surah + ':' + hit.ayah"></bdi></p>
                                        <p lang="ar" dir="rtl" class="font-arabic text-[20px] leading-[1.9]" x-text="hit.text"></p>
                                        <button type="button" class="mt-1 inline-flex min-h-[44px] items-center text-[14px] font-semibold underline {{ $focus }}" x-on:click="$dispatch('lisan-search-pick', { surah: hit.surah, ayah: hit.ayah })">{{ __('Recite this verse') }}</button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>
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
