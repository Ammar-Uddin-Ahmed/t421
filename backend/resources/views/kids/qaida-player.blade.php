<x-layouts.learner :title="__('Qaida with me')">
    @vite('resources/js/qaida-player.ts')
    <style>
        @keyframes wobble { 0%, 100% { transform: translateX(0) } 25% { transform: translateX(-6px) } 75% { transform: translateX(6px) } }
        @keyframes star-pop { 0% { transform: scale(0) rotate(-30deg); opacity: 0 } 70% { transform: scale(1.25) rotate(8deg); opacity: 1 } 100% { transform: scale(1) rotate(0) } }
        /* Walkthrough: a glowing ring and a bobbing hand on the one control to tap next. */
        @keyframes coach-ring { 0%, 100% { box-shadow: 0 0 0 0 rgba(212, 160, 23, .55) } 50% { box-shadow: 0 0 0 12px rgba(212, 160, 23, 0) } }
        @keyframes coach-bob { 0%, 100% { transform: translate(-50%, 0) } 50% { transform: translate(-50%, -10px) } }
        .coach-on { animation: coach-ring 1.4s ease-in-out infinite; }
        .coach-hand { position: absolute; left: 50%; top: calc(100% - 8px); display: flex; flex-direction: column; align-items: center; gap: 2px; line-height: 1; pointer-events: none; z-index: 5; animation: coach-bob 1s ease-in-out infinite; filter: drop-shadow(0 2px 3px rgba(0,0,0,.25)); }
        .coach-finger { font-size: 38px; }
        .coach-tip { position: relative; white-space: nowrap; background: #134e3a; color: #fff; font-family: inherit; font-size: 17px; font-weight: 600; padding: 8px 14px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,.18); }
        .coach-tip::before { content: ''; position: absolute; top: -6px; left: 50%; width: 12px; height: 12px; background: inherit; transform: translateX(-50%) rotate(45deg); }
        @media (prefers-reduced-motion: reduce) { .coach-on, .coach-hand { animation: none; } }
        @keyframes nudge { 0%, 100% { transform: scale(1) } 50% { transform: scale(1.06) } }
        @media (prefers-reduced-motion: reduce) { [data-motion] { animation: none !important; transition: none !important } }
    </style>
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2';
        $tile = 'rounded-[28px] bg-card shadow-[0_6px_0_var(--kids-shadow)] transition active:translate-y-[3px] active:shadow-[0_3px_0_var(--kids-shadow)]';
        $round = 'inline-flex h-[72px] w-[72px] items-center justify-center rounded-full bg-card shadow-[0_4px_0_var(--kids-shadow)] transition active:translate-y-[2px]';
        $config = [
            'childId' => (string) auth()->id(),
            'server' => ['step' => $session['step'], 'item' => $session['item'], 'finished' => $session['finished'], 'stars' => $session['stars']],
            'approved' => $approvedAudio,
            'urls' => ['answer' => route('kids.qaida.answer'), 'sync' => route('kids.qaida.sync')],
            'csrf' => csrf_token(),
        ];
    @endphp
    {{--
        The Qaida lesson player (kids mode): one screen, no navigation for the child. The lesson logic is the shared
        engine (shared/qaida/engine) run by resources/js/qaida-player.ts; this file is markup only.
        Per lesson: big letter, tap to hear (slow repeat too), tap each vowel, "which one did you hear?", stars, next.
        Grown-ups reach progress, sound and reset through the lock in the corner: press and hold, then a sum.
    --}}
    <div class="bg-kids-ground min-h-screen">
        <div class="mx-auto max-w-[860px] px-4 pb-20 pt-6 sm:px-8" x-data="qaidaPlayer(@js($config + ['coachTips' => ['glyph' => __('Tap the letter'), 'start' => __('Tap to start'), 'again' => __('Hear it again'), 'slow' => __('Now hear it slowly'), 'next' => __('Tap to go on'), 'item' => __('Tap to hear this one')]]))" data-testid="qaida-player">

            {{-- Green rounded header: stars, progress, and the grown-ups' corner. --}}
            <header class="flex items-center gap-3 rounded-[28px] bg-[var(--accent)] px-4 py-3 text-white shadow-[0_6px_0_var(--kids-shadow)] sm:gap-5 sm:px-6">
                <p class="flex min-h-[48px] flex-none items-center gap-2 rounded-full bg-white/15 px-4 text-[20px] font-semibold" data-testid="qaida-stars">
                    <x-ui.icon name="star-fill" class="h-6 w-6 text-gold" /><span x-text="stars">0</span>
                    <span class="sr-only">{{ __('stars') }}</span>
                </p>
                <div class="h-4 flex-1 overflow-hidden rounded-full bg-white/25" role="progressbar" aria-label="{{ __('Progress') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress">
                    <div class="h-full rounded-full bg-gold transition-[width] duration-700" data-motion :style="`width: ${progress}%`"></div>
                </div>
                <button type="button" data-testid="qaida-parent"
                        class="relative grid h-12 w-12 flex-none place-items-center rounded-full bg-white/15 text-white {{ $focus }}"
                        aria-label="{{ __('For grown-ups: press and hold') }}"
                        @pointerdown.prevent="holdStart()" @pointerup="holdEnd()" @pointerleave="holdEnd()" @pointercancel="holdEnd()"
                        @keydown.space.prevent="gate.step === 'closed' && holdStart()" @keyup.space="holdEnd()" @contextmenu.prevent>
                    <span class="absolute inset-0 rounded-full" :style="`background: conic-gradient(rgba(255,255,255,.55) ${gate.hold * 3.6}deg, transparent 0)`" x-show="gate.step === 'holding'"></span>
                    <x-ui.icon name="lock" class="relative h-5 w-5" />
                </button>
            </header>

            <section class="mt-6 flex min-h-[460px] flex-col items-center justify-center rounded-[32px] bg-card px-5 py-10 text-center shadow-[0_6px_0_var(--kids-shadow)]" aria-live="polite">
                <p x-show="!ready" class="text-[18px] text-ink2">{{ __('Loading…') }}</p>

                {{-- Which stage this lesson belongs to, so a new topic does not look like lesson 1 again. --}}
                <p x-show="ready && stage && {'intro':1,'hear':1,'harakat':1,'quiz':1}[phase]" x-cloak data-testid="qaida-stage"
                   class="mb-3 inline-block rounded-full bg-[#f6ecd3] px-4 py-1 text-[15px] font-semibold text-[#7a5a12]" dir="auto"
                   x-text="({ letters: @js(__('Letters')), joined: @js(__('Joined letters · shapes in a word')), harakat: @js(__('Short vowels · fatha, kasra, damma')), tanween: @js(__('Tanween · double vowels')), madd: @js(__('Long vowels · madd')), sukoon: @js(__('Sukoon · a letter with no vowel')), shaddah: @js(__('Shaddah · a doubled letter')), words: @js(__('Words')) })[stage] + (stageLesson ? ' · ' + @js(__('Lesson :n of :total')).replace(':n', stageLesson).replace(':total', stageTotal) : '')"></p>
                {{-- What this screen is for: one line, for the grown-up sitting with the child. --}}
                <p x-show="ready && {'intro':1,'hear':1,'harakat':1,'quiz':1,'reward':1}[phase]" x-cloak data-testid="qaida-step-hint"
                   class="mb-6 max-w-[560px] text-[17px] text-ink2" dir="auto"
                   x-text="({ intro: hasOwnSound ? @js(__('Step 1 of 3: meet the letter. Tap it to hear its name.')) : @js(__('Step 1 of 3: these letters take the vowels next. Tap to start.')), hear: @js(__('Step 1 of 3: hear it again, or slowly. Then tap the arrow.')), harakat: joined ? (items.length === 2 ? @js(__('Step 2 of 3: this letter has only two shapes, alone and joined to the letter before it. Tap each one, it sounds the same.')) : @js(__('Step 2 of 3: the same letter at the start, middle and end of a word. Tap each one, it sounds the same.'))) : @js(__('Step 2 of 3: tap each tile to hear the letter with each vowel.')), quiz: @js(__('Step 3 of 3: listen, then tap the tile that matches the sound.')), reward: @js(__('Lesson finished. The next letter is coming up.')) })[phase] ?? ''"></p>

                {{-- The big letter: tap to hear it. --}}
                <template x-if="ready && (phase === 'intro' || phase === 'hear')">
                    <div class="flex w-full flex-col items-center">
                        <button type="button" @click="phase === 'intro' ? tapGlyph() : replay()" data-testid="qaida-glyph"
                                class="{{ $tile }} relative grid min-h-[220px] min-w-[220px] place-items-center px-10 {{ $focus }}"
                                :style="phase === 'intro' ? 'animation: nudge 1.6s ease-in-out infinite' : ''" data-motion
                                :aria-label="hasOwnSound ? @js(__('Tap to hear')) : @js(__('Tap to start'))" :class="coach() === 'glyph' && 'coach-on'">
                            <span x-show="coach() === 'glyph'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span>
                            <span lang="ar" dir="rtl" class="font-quran text-[128px] leading-[1.5] text-ink sm:text-[160px]" x-text="glyph"></span>
                        </button>
                        <p x-show="phase === 'intro' && coach() !== 'glyph'" class="mt-5 inline-flex items-center gap-2 text-[20px] font-semibold text-ink2"><x-ui.icon name="speaker" class="h-6 w-6" />{{ __('Tap to hear') }}</p>
                        <div x-show="phase === 'hear'" x-cloak class="mt-8 flex items-center gap-4">
                            <button type="button" @click="replay()" class="{{ $round }} relative {{ $focus }}" :class="coach() === 'again' && 'coach-on'" aria-label="{{ __('Hear again') }}" data-testid="qaida-replay"><span x-show="coach() === 'again'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span><x-ui.icon name="speaker" class="h-8 w-8" /></button>
                            <button type="button" @click="replay(true)" class="{{ $round }} relative {{ $focus }}" :class="coach() === 'slow' && 'coach-on'" aria-label="{{ __('Hear it slowly') }}" data-testid="qaida-slow"><span x-show="coach() === 'slow'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span><x-ui.icon name="gauge" class="h-8 w-8" /></button>
                            <button type="button" @click="next()" class="btn-gold relative inline-flex min-h-[72px] min-w-[140px] items-center justify-center rounded-full px-8 {{ $focus }}" :class="coach() === 'next' && 'coach-on'" aria-label="{{ __('Next') }}" data-testid="qaida-next"><span x-show="coach() === 'next'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span><x-ui.icon name="chevron" class="h-9 w-9 rtl:rotate-180" /></button>
                        </div>
                    </div>
                </template>

                {{-- Each vowel: tap to hear. All heard leads to the question by itself. --}}
                <template x-if="ready && phase === 'harakat'">
                    <div class="w-full">
                        <p x-show="hasOwnSound" lang="ar" dir="rtl" class="font-quran text-[56px] leading-[1.5] text-ink2" x-text="glyph"></p>
                        <div class="mx-auto mt-4 grid gap-4" :class="items.length > 3 ? 'max-w-[640px] grid-cols-3 sm:grid-cols-4' : (items.length === 2 ? 'max-w-[430px] grid-cols-2' : 'max-w-[640px] grid-cols-3')" dir="rtl">
                            <template x-for="(it, i) in items" :key="i">
                                <button type="button" @click="tapItem(i)" lang="ar" data-testid="qaida-item"
                                        class="{{ $tile }} relative min-h-[132px] border-4 px-2 {{ $focus }}"
                                        :class="[it.heard ? 'border-[var(--accent)]' : 'border-transparent', coach() === 'item-' + i && 'coach-on']">
                                    <span x-show="coach() === 'item-' + i" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span>
                                    <span class="font-quran text-[56px] leading-[1.6] text-ink sm:text-[68px]" x-text="it.glyph"></span>
                                    <span x-show="it.heard" class="absolute end-2 top-2 grid h-7 w-7 place-items-center rounded-full bg-[var(--accent)] text-white"><x-ui.icon name="check" class="h-4 w-4" /></span>
                                </button>
                            </template>
                        </div>
                        <div class="mt-8 flex justify-center">
                            <button type="button" @click="next()" :disabled="!items.every((it) => it.heard)"
                                    class="btn-gold inline-flex min-h-[72px] min-w-[140px] items-center justify-center rounded-full px-8 relative transition disabled:cursor-not-allowed disabled:opacity-40 {{ $focus }}" :class="coach() === 'next' && 'coach-on'"
                                    aria-label="{{ __('Next') }}" data-testid="qaida-harakat-next"><span x-show="coach() === 'next'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span><x-ui.icon name="chevron" class="h-9 w-9 rtl:rotate-180" /></button>
                        </div>
                    </div>
                </template>

                {{-- Which one did you hear? A wrong pick replays the sound; the child simply tries again. --}}
                <template x-if="ready && phase === 'quiz'">
                    <div class="w-full">
                        <p class="text-[24px] font-semibold">{{ __('Which one did you hear?') }}</p>
                        <div class="mt-4 flex justify-center gap-4">
                            <button type="button" @click="replay()" class="{{ $round }} relative h-[60px] w-[60px] {{ $focus }}" :class="coach() === 'again' && 'coach-on'" aria-label="{{ __('Hear again') }}"><span x-show="coach() === 'again'" x-cloak class="coach-hand" aria-hidden="true"><span class="coach-finger">👆</span><span class="coach-tip" x-text="coachTip()"></span></span><x-ui.icon name="speaker" class="h-7 w-7" /></button>
                            <button type="button" @click="replay(true)" class="{{ $round }} h-[60px] w-[60px] {{ $focus }}" aria-label="{{ __('Hear it slowly') }}"><x-ui.icon name="gauge" class="h-7 w-7" /></button>
                        </div>
                        <div class="mx-auto mt-6 grid max-w-[640px] grid-cols-3 gap-4" dir="rtl">
                            <template x-for="(c, i) in choices" :key="i">
                                <button type="button" @click="answer(i)" lang="ar" data-testid="qaida-choice"
                                        class="{{ $tile }} min-h-[150px] border-4 px-2 {{ $focus }}"
                                        :class="right === i ? 'border-ok scale-105' : (wrong === i ? 'border-gold animate-[wobble_0.5s]' : 'border-transparent')" data-motion>
                                    <span class="font-quran text-[60px] leading-[1.6] text-ink sm:text-[72px]" x-text="c.glyph"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Stars, then on to the next letter by itself. --}}
                <template x-if="ready && phase === 'reward'">
                    <div data-testid="qaida-reward">
                        <div class="flex justify-center gap-3">
                            <template x-for="n in lastStars" :key="n">
                                <span :style="`animation: star-pop .5s ${n * 0.15}s both`" data-motion><x-ui.icon name="star-fill" class="h-20 w-20 text-gold" /></span>
                            </template>
                        </div>
                        <p class="mt-4 text-[30px] font-semibold">{{ __('Well done!') }}</p>
                    </div>
                </template>

                {{-- Every enabled lesson is behind the child: more come later. Never a dead end. --}}
                <template x-if="ready && (phase === 'soon' || phase === 'done')">
                    <div data-testid="qaida-soon">
                        <x-ui.icon name="star-fill" class="mx-auto h-16 w-16 text-gold" />
                        <p class="mt-4 text-[28px] font-semibold" x-text="phase === 'done' ? @js(__('All done! You finished the Qaida.')) : @js(__('More lessons are coming soon'))"></p>
                        <p class="mt-2 text-[18px] text-ink2">{{ __('Play the letters again to win more stars.') }}</p>
                        <button type="button" @click="replayAll()" data-testid="qaida-replay-all" class="btn-gold mt-6 inline-flex min-h-[72px] min-w-[200px] items-center justify-center gap-2 rounded-full px-8 text-[22px] font-semibold {{ $focus }}"><x-ui.icon name="play-fill" class="h-7 w-7" />{{ __('Play again') }}</button>
                    </div>
                </template>
            </section>

            {{-- Parental gate: a sum, after the hold. --}}
            <div x-show="gate.step === 'sum'" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @keydown.escape.window="closeGate()">
                <form role="dialog" aria-modal="true" aria-labelledby="qaida-gate-title" class="w-full max-w-[380px] rounded-[28px] bg-card p-6 shadow-xl" @submit.prevent="checkSum()" data-testid="qaida-gate">
                    <h2 id="qaida-gate-title" class="text-[20px] font-semibold">{{ __('For grown-ups') }}</h2>
                    <label class="mt-3 block text-[17px]" for="qaida-gate-answer"><span x-text="`${gate.a} + ${gate.b} = ?`"></span></label>
                    <input id="qaida-gate-answer" x-model="gate.answer" inputmode="numeric" autocomplete="off" class="mt-2 w-full rounded-2xl border border-line px-4 py-3 text-[20px] {{ $focus }}" x-effect="gate.step === 'sum' && $nextTick(() => $el.focus())">
                    <p x-show="gate.error" class="mt-2 text-[15px] text-bad">{{ __('Not quite. Try again.') }}</p>
                    <div class="mt-5 flex justify-end gap-3">
                        <button type="button" @click="closeGate()" class="min-h-[48px] rounded-full px-5 font-semibold text-ink2 {{ $focus }}">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn-gold min-h-[48px] rounded-full px-6 font-semibold {{ $focus }}">{{ __('Open') }}</button>
                    </div>
                </form>
            </div>

            {{-- Grown-ups: progress, sound, start again. --}}
            <div x-show="parentOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @keydown.escape.window="closeGate()">
                <section role="dialog" aria-modal="true" aria-labelledby="qaida-parent-title" class="w-full max-w-[440px] rounded-[28px] bg-card p-6 shadow-xl" data-testid="qaida-parent-panel">
                    <h2 id="qaida-parent-title" class="text-[22px] font-semibold">{{ __('Qaida progress') }}</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-[16px]">
                        <div class="rounded-2xl bg-sunk p-4"><dt class="text-ink2">{{ __('Lessons') }}</dt><dd class="mt-1 text-[22px] font-semibold"><bdi x-text="`${lessonsDone} / ${lessonsTotal}`"></bdi></dd></div>
                        <div class="rounded-2xl bg-sunk p-4"><dt class="text-ink2">{{ __('Stars') }}</dt><dd class="mt-1 text-[22px] font-semibold" x-text="stars"></dd></div>
                    </dl>
                    <button type="button" @click="toggleSound()" role="switch" :aria-checked="soundOn" class="mt-4 flex min-h-[56px] w-full items-center justify-between rounded-2xl bg-sunk px-4 text-[17px] font-semibold {{ $focus }}" data-testid="qaida-sound">
                        <span class="inline-flex items-center gap-2"><x-ui.icon name="speaker" class="h-5 w-5" />{{ __('Sound') }}</span>
                        <span class="relative h-7 w-12 rounded-full transition" :class="soundOn ? 'bg-[var(--accent)]' : 'bg-line'"><span class="absolute top-1 h-5 w-5 rounded-full bg-white transition-all" :class="soundOn ? 'start-6' : 'start-1'"></span></span>
                    </button>
                    <div class="mt-4">
                        <button type="button" x-show="!confirmReset" @click="confirmReset = true" class="flex min-h-[56px] w-full items-center gap-2 rounded-2xl bg-sunk px-4 text-[17px] font-semibold {{ $focus }}" data-testid="qaida-reset"><x-ui.icon name="refresh" class="h-5 w-5" />{{ __('Start again from the first letter') }}</button>
                        <div x-show="confirmReset" class="rounded-2xl bg-sunk p-4">
                            <p class="text-[16px]">{{ __('This restarts the child’s lessons from the first letter, on this device only. Their stars are kept.') }}</p>
                            <div class="mt-3 flex justify-end gap-3">
                                <button type="button" @click="confirmReset = false" class="min-h-[48px] rounded-full px-5 font-semibold text-ink2 {{ $focus }}">{{ __('Cancel') }}</button>
                                <button type="button" @click="resetProgress()" class="btn-gold min-h-[48px] rounded-full px-6 font-semibold {{ $focus }}" data-testid="qaida-reset-confirm">{{ __('Start again') }}</button>
                            </div>
                        </div>
                    </div>
                    @if ($childOnly ?? false)
                        @include('kids.partials.qaida-exits', ['handedOver' => $handedOver ?? false])
                    @endif
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="closeGate()" class="btn-gold min-h-[48px] rounded-full px-6 font-semibold {{ $focus }}">{{ __('Done') }}</button>
                    </div>
                    <p class="mt-4 text-[13px] text-ink2" dir="auto" data-testid="qaida-voice-credit">{{ __('Qaida voices: SILMA TTS (SILMA AI), Apache 2.0; ClArTTS (MBZUAI), CC BY 4.0, via Piper.') }}</p>
                </section>
            </div>
        </div>
    </div>
</x-layouts.learner>
