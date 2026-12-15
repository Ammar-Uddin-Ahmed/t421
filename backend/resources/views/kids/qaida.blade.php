<x-layouts.learner :title="__('Qaida with me')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2';
        $s = $session;
    @endphp
    {{--
        Guided Qaida (F-013 in kids mode). The child taps Start once; the player then shows each item very large, plays its
        sound (only from an approved source; none yet, so it waits in silence), gives a "your turn" pause, repeats, and
        moves on by itself, saving the place after every item. After a short round it stops with "Well done". Steps and
        items come unchanged from Qaida::lessons().
    --}}
    <div class="bg-kids-ground min-h-screen">
        <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8"
             x-data="{
                items: @js($s['items']), step: {{ $s['step'] }}, item: {{ $s['item'] }}, stepCount: {{ $s['step_count'] }},
                roundSize: {{ $s['round_size'] }}, done: 0, rep: 0, repeats: 2, phase: 'ready', timer: null, player: null,
                wait(ms, then) { clearTimeout(this.timer); this.timer = setTimeout(then, ms); },
                start() { this.rep = 0; this.say(); },
                say() {
                    this.phase = 'listen';
                    const url = this.items[this.item]?.audio_url;
                    if (url) { this.player = new Audio(url); this.player.onended = () => this.turn(); this.player.onerror = () => this.wait(2500, () => this.turn()); this.player.play().catch(() => this.wait(2500, () => this.turn())); }
                    else { this.wait(2500, () => this.turn()); }
                },
                turn() { this.phase = 'turn'; this.wait(3000, () => { this.rep++; this.rep < this.repeats ? this.say() : this.next(); }); },
                async next() {
                    const last = this.item + 1 >= this.items.length;
                    const to = last ? { step: this.step + 1, item: 0 } : { step: this.step, item: this.item + 1 };
                    const res = await fetch(@js(route('kids.qaida.move')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: JSON.stringify(to) });
                    if (! res.ok) { this.phase = 'paused'; return; }
                    this.done++;
                    if (last) { this.phase = 'well'; return; }
                    this.item = to.item; this.rep = 0;
                    this.done >= this.roundSize ? (this.phase = 'well') : this.say();
                },
                pause() { clearTimeout(this.timer); this.player?.pause(); this.phase = 'paused'; },
             }"
             @keydown.escape.window="pause()">
            <a href="{{ route('kids.home') }}" class="inline-flex min-h-[48px] items-center gap-2 text-[16px] font-semibold text-ink no-underline {{ $focus }}"><x-ui.icon name="back" class="h-5 w-5 rtl:rotate-180" />{{ __('Back home') }}</a>

            @if ($s['finished'])
                <section class="mt-6 rounded-[32px] bg-card px-6 py-12 text-center shadow-[0_6px_0_var(--kids-shadow)]" data-testid="kids-qaida-finished">
                    <x-ui.icon name="star-fill" class="mx-auto h-16 w-16 text-gold" />
                    <h1 class="mt-4 text-[28px] font-semibold">{{ __('All done! You finished the Qaida.') }}</h1>
                </section>
            @else
                <p class="mt-2 text-[17px] font-semibold text-ink2" data-testid="kids-qaida-step"><bdi>{{ __('Step :n of :total', ['n' => $s['step'] + 1, 'total' => $s['step_count']]) }}</bdi> · {{ $s['step_title'] }}</p>

                <section class="mt-4 rounded-[32px] bg-card px-6 py-12 text-center shadow-[0_6px_0_var(--kids-shadow)]" aria-live="polite">
                    <p lang="ar" dir="rtl" class="font-quran text-[72px] leading-[1.6] text-ink transition-transform duration-500 sm:text-[96px]"
                       :class="phase === 'listen' ? 'scale-110' : 'scale-100'" x-text="items[item]?.text" data-testid="kids-qaida-item">{{ $s['items'][$s['item']]['text'] ?? '' }}</p>
                    <p class="mt-4 min-h-[32px] text-[22px] font-semibold">
                        <span x-show="phase === 'listen'" x-cloak class="inline-flex items-center gap-2"><x-ui.icon name="speaker" class="h-6 w-6" />{{ __('Listen') }}</span>
                        <span x-show="phase === 'turn'" x-cloak class="text-em">{{ __('Your turn!') }}</span>
                    </p>
                </section>

                @if ($s['audio_pending'])
                    <p class="mt-4 inline-flex w-full items-center justify-center gap-2 text-center text-[14px] text-ink2" data-testid="kids-qaida-audio-pending"><x-ui.icon name="speaker" class="h-5 w-5 opacity-50" />{{ __('Sounds are waiting for scholar approval. Say each one with a grown-up for now.') }}</p>
                @else
                    <p class="mt-4 text-center text-[13px] text-ink2" data-testid="kids-qaida-audio-credit">{{ $s['audio_credit'] }}</p>
                @endif

                <div class="mt-6 flex justify-center">
                    <button type="button" x-show="phase === 'ready' || phase === 'paused'" @click="start()" data-testid="kids-qaida-start" class="btn-gold inline-flex min-h-[72px] min-w-[200px] items-center justify-center gap-2 rounded-full px-8 text-[22px] font-semibold {{ $focus }}"><x-ui.icon name="play" class="h-7 w-7" /><span x-text="phase === 'paused' ? @js(__('Play')) : @js(__('Start'))">{{ __('Start') }}</span></button>
                    <button type="button" x-show="phase === 'listen' || phase === 'turn'" x-cloak @click="pause()" data-testid="kids-qaida-pause" class="inline-flex min-h-[72px] min-w-[200px] items-center justify-center gap-2 rounded-full bg-card px-8 text-[22px] font-semibold shadow-[0_4px_0_var(--kids-shadow)] {{ $focus }}"><x-ui.icon name="pause" class="h-7 w-7" />{{ __('Pause') }}</button>
                    <div x-show="phase === 'well'" x-cloak class="text-center" data-testid="kids-qaida-well-done">
                        <x-ui.icon name="star-fill" class="mx-auto h-14 w-14 text-gold" />
                        <p class="mt-2 text-[26px] font-semibold">{{ __('Well done!') }}</p>
                        <button type="button" @click="window.location.reload()" class="btn-gold mt-4 inline-flex min-h-[64px] min-w-[180px] items-center justify-center rounded-full px-8 text-[20px] font-semibold {{ $focus }}">{{ __('More') }}</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.learner>
