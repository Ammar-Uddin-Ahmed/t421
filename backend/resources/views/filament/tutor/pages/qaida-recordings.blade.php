<x-filament-panels::page>
    <x-speech.script />
    @php
        $clips = $this->clips;
        $total = collect($this->steps)->sum(fn ($s) => count($s['items']));
    @endphp

    <x-filament::section>
        <div class="space-y-2 text-sm">
            <p>{{ __('Record each Qaida item in order, as you would teach it to a young child: clearly, at a calm pace, with correct makhraj. For an item with three sounds, say all three in one recording.') }}</p>
            <p>{{ __('Fastest: press Record whole step and read the step\'s items in order: say each item\'s sounds together (بَ بِ بُ), then pause about two seconds. The recording is cut at the pauses into one clip per item. You can also upload a recording of a step made on your phone. Letter forms use the Letters sounds, so they need no recording.') }}</p>
            <p>{{ __('To fix one item, press Record, say the item, press Stop. Play it back and record again if needed. When you are happy, send the set to the scholar board. Children hear it only after the board approves it.') }}</p>
            <p class="font-semibold" data-testid="qaida-recorded-count">{{ __(':done of :total recorded', ['done' => count($clips), 'total' => $total]) }}</p>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="submit" wire:confirm="{{ __('Send these recordings to the scholar board for review? Later changes need a new submission.') }}" :disabled="count($clips) === 0" icon="heroicon-o-paper-airplane">
                {{ __('Send to the scholar board') }}
            </x-filament::button>
            @if (count($clips) < $total)
                <span class="text-sm text-gray-500">{{ __('Items without a recording stay silent for children.') }}</span>
            @endif
        </div>
        @foreach ($this->submissions as $s)
            <p class="mt-3 text-sm text-gray-600">
                {{ __('Sent :date: :count recordings', ['date' => $s->created_at->toDateString(), 'count' => $s->item_count]) }} ·
                @if ($s->published_at) <span class="font-semibold text-success-600">{{ __('Approved and live for children') }}</span>
                @elseif ($s->source->status === 'approved') <span class="font-semibold">{{ __('Approved by the board, waiting to be published') }}</span>
                @elseif ($s->source->status === 'withdrawn') <span>{{ __('Not approved') }}</span>
                @else <span>{{ __('Waiting for the scholar board') }}</span>
                @endif
            </p>
            @php
                $flagged = collect($s->itemVerdicts())->filter(fn ($v) => in_array($v['verdict'], ['fail', 'minor'], true));
                $texts = collect($this->steps)->flatMap(fn ($st) => $st['items'])->pluck('text', 'key');
                $problemLabels = \App\Models\QaidaItemReview::problemLabels();
            @endphp
            @if (! $s->published_at && $flagged->isNotEmpty())
                <ul class="mt-1 ms-4 list-disc space-y-1 text-sm" data-testid="qaida-flagged-{{ $s->id }}">
                    @foreach ($flagged as $key => $v)
                        <li>
                            <span lang="ar" dir="rtl" class="text-lg">{{ $texts[$key] ?? $key }}</span>
                            <span class="{{ $v['verdict'] === 'fail' ? 'font-semibold text-danger-600' : 'text-warning-600' }}">
                                {{ $v['verdict'] === 'fail' ? __('Failed: record again') : __('Minor: could be better') }}
                            </span>
                            @if ($v['problems'])
                                · {{ collect($v['problems'])->map(fn ($p) => $problemLabels[$p] ?? $p)->implode(', ') }}
                            @endif
                            @foreach ($v['notes'] as $note)
                                · <em>{{ $note }}</em>
                            @endforeach
                        </li>
                    @endforeach
                </ul>
                @if ($flagged->contains(fn ($v) => $v['verdict'] === 'fail'))
                    <p class="mt-1 text-sm">{{ __('Record the failed items again below, then send the set to the scholar board again.') }}</p>
                @endif
            @endif
        @endforeach
    </x-filament::section>

    <div x-data x-init="if (! window.LisanVoice.supported()) { $el.querySelector('[data-unsupported]').hidden = false }">
        <p data-unsupported hidden class="text-sm font-semibold text-danger-600">{{ __('This browser cannot record audio. Use a recent Chrome, Edge, Firefox or Safari, and allow the microphone.') }}</p>
    </div>

    @foreach ($this->steps as $n => $step)
        <x-filament::section collapsible :collapsed="$n > 0" :heading="__('Step :n: :title', ['n' => $n + 1, 'title' => $step['title']])" :description="$step['intro']">
            @if ($step['key'] === 'forms')
                <p class="mb-2 text-sm font-semibold" data-testid="qaida-forms-note">{{ __('These use the Letters recordings: each letter sounds the same in every position.') }}</p>
            @else
                <div class="mb-4 rounded-lg border border-gray-200 p-4 dark:border-white/10" data-testid="qaida-take-{{ $step['key'] }}"
                     x-data="{
                        items: @js(array_column($step['items'], 'text')),
                        rec: null, busy: false, error: '', level: 0, peak: 0, meter: null, ctx: null, at: 0, quietSince: 0, speaking: false,
                        async start() {
                            this.error = ''; this.peak = 0; this.level = 0; this.at = 0; this.speaking = false; this.quietSince = Date.now();
                            try { this.rec = await window.LisanVoice.start(); } catch (e) {
                                this.error = e && e.name === 'NotFoundError' ? @js(__('No microphone was found. Connect one and try again.'))
                                    : (e && e.name === 'NotReadableError' ? @js(__('The microphone is in use by another app. Close it and try again.'))
                                    : @js(__('Allow the microphone to record: click the icon at the left of the address bar, allow the microphone, then reload the page.')));
                                return;
                            }
                            this.ctx = new AudioContext();
                            const analyser = this.ctx.createAnalyser(); analyser.fftSize = 1024;
                            this.ctx.createMediaStreamSource(this.rec.stream).connect(analyser);
                            const data = new Uint8Array(analyser.fftSize);
                            this.meter = setInterval(() => {
                                analyser.getByteTimeDomainData(data);
                                let max = 0; for (const v of data) { max = Math.max(max, Math.abs(v - 128)); }
                                this.level = Math.min(100, Math.round(max / 128 * 300)); this.peak = Math.max(this.peak, this.level);
                                // Follow the reader: after a sound and then about half a second of quiet, move to the next item.
                                const loud = this.level > Math.max(6, this.peak * 0.25);
                                if (loud) { this.speaking = true; this.quietSince = Date.now(); }
                                else if (this.speaking && Date.now() - this.quietSince > 1200) { this.speaking = false; this.at = Math.min(this.at + 1, this.items.length); }
                            }, 50);
                        },
                        async stop() {
                            clearInterval(this.meter); this.ctx?.close();
                            const r = await this.rec.stop(); this.rec = null; this.level = 0;
                            if (this.peak < 4) { this.error = @js(__('We heard nothing. Check that the right microphone is chosen and not muted (Windows sound settings, and the microphone icon in the address bar), then record again.')); return; }
                            this.busy = true;
                            const file = new File([r.blob], 'take.' + window.LisanVoice.extension(r.type), { type: r.type });
                            $wire.upload('take', file,
                                () => $wire.saveTake(@js($step['key'])).finally(() => { this.busy = false; }),
                                () => { this.busy = false; this.error = @js(__('The upload failed. Try again.')); });
                        },
                     }">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-filament::button x-show="! rec" x-bind:disabled="busy" x-on:click="start()" icon="heroicon-o-microphone">
                            {{ __('Record whole step') }}
                        </x-filament::button>
                        <x-filament::button x-show="rec" x-cloak x-on:click="stop()" color="danger" icon="heroicon-o-stop">
                            {{ __('Stop and cut') }}
                        </x-filament::button>
                        <span x-show="rec" x-cloak class="inline-block h-2 w-32 overflow-hidden rounded bg-gray-200 dark:bg-white/10" role="meter" aria-label="{{ __('Microphone level') }}" :aria-valuenow="level">
                            <span class="block h-full bg-success-500 transition-[width] duration-75" :style="`width: ${level}%`"></span>
                        </span>
                        <span x-show="! rec" class="text-sm text-gray-500">{{ __('or upload a recording of this step:') }}</span>
                        <input x-show="! rec" type="file" accept="audio/*" wire:model="take" x-on:change="$wire.set('takeStep', @js($step['key']), false)" class="text-sm" aria-label="{{ __('Upload a recording of this step') }}" />
                        @if ($take && $takeStep === $step['key'])
                            <x-filament::button size="sm" wire:click="saveTake('{{ $step['key'] }}')" icon="heroicon-o-scissors">{{ __('Cut and save') }}</x-filament::button>
                        @endif
                        <span x-show="busy" x-cloak class="text-sm text-gray-500">{{ __('Cutting…') }}</span>
                        <span wire:loading wire:target="saveTake" class="text-sm text-gray-500">{{ __('Cutting…') }}</span>
                    </div>
                    <div x-show="rec" x-cloak class="mt-4 flex flex-wrap items-baseline gap-4">
                        <span class="text-sm text-gray-500" x-text="at < items.length ? @js(__('Say now:')) + ' ' + (at + 1) + ' / ' + items.length : @js(__('All read. Press Stop and cut.'))"></span>
                        <span lang="ar" dir="rtl" class="text-6xl leading-relaxed text-primary-600" x-text="items[at] ?? ''"></span>
                        <span lang="ar" dir="rtl" class="text-3xl leading-relaxed text-gray-400" x-text="items[at + 1] ?? ''"></span>
                    </div>
                    <p x-show="rec" x-cloak class="mt-2 text-xs text-gray-500">{{ __('The highlight follows your pauses; if it gets ahead or behind, just keep reading in order. Only the recording counts.') }}</p>
                    <span x-show="error" x-cloak x-text="error" class="mt-2 block text-sm text-danger-600"></span>
                </div>
            @endif
            <div class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($step['items'] as $item)
                    @php $url = $clips[$item['key']] ?? null; @endphp
                    <div wire:key="qaida-{{ $item['key'] }}" class="flex flex-wrap items-center gap-4 py-3" data-testid="qaida-row-{{ $item['key'] }}"
                         x-data="{
                            rec: null, busy: false, error: '', level: 0, peak: 0, meter: null, ctx: null,
                            async start() {
                                this.error = ''; this.peak = 0; this.level = 0;
                                try { this.rec = await window.LisanVoice.start(); } catch (e) {
                                    this.error = e && e.name === 'NotFoundError' ? @js(__('No microphone was found. Connect one and try again.'))
                                        : (e && e.name === 'NotReadableError' ? @js(__('The microphone is in use by another app. Close it and try again.'))
                                        : @js(__('Allow the microphone to record: click the icon at the left of the address bar, allow the microphone, then reload the page.')));
                                    return;
                                }
                                // Live level, so a muted or wrong microphone shows at once.
                                this.ctx = new AudioContext();
                                const analyser = this.ctx.createAnalyser(); analyser.fftSize = 1024;
                                this.ctx.createMediaStreamSource(this.rec.stream).connect(analyser);
                                const data = new Uint8Array(analyser.fftSize);
                                this.meter = setInterval(() => {
                                    analyser.getByteTimeDomainData(data);
                                    let max = 0; for (const v of data) { max = Math.max(max, Math.abs(v - 128)); }
                                    this.level = Math.min(100, Math.round(max / 128 * 300)); this.peak = Math.max(this.peak, this.level);
                                }, 80);
                            },
                            async stop() {
                                clearInterval(this.meter); this.ctx?.close();
                                const r = await this.rec.stop(); this.rec = null; this.level = 0;
                                if (this.peak < 4) { this.error = @js(__('We heard nothing. Check that the right microphone is chosen and not muted (Windows sound settings, and the microphone icon in the address bar), then record again.')); return; }
                                this.busy = true;
                                const file = new File([r.blob], 'clip.' + window.LisanVoice.extension(r.type), { type: r.type });
                                $wire.upload('clip', file,
                                    () => $wire.saveClip(@js($item['key']), r.ms).finally(() => { this.busy = false; }),
                                    () => { this.busy = false; this.error = @js(__('The upload failed. Try again.')); });
                            },
                         }">
                        <span class="w-28 text-xs text-gray-500" dir="ltr">{{ $item['key'] }}</span>
                        <span lang="ar" dir="rtl" class="min-w-40 text-3xl leading-relaxed">{{ $item['text'] }}</span>
                        <span class="w-28 text-sm text-gray-500">{{ $item['label'] }}</span>
                        <div class="ms-auto flex flex-wrap items-center gap-2">
                            @if ($url)
                                <audio controls preload="none" src="{{ $url }}" class="h-9"></audio>
                            @endif
                            <x-filament::button size="sm" x-show="! rec" x-bind:disabled="busy" x-on:click="start()" :color="$url ? 'gray' : 'primary'" icon="heroicon-o-microphone">
                                {{ $url ? __('Record again') : __('Record') }}
                            </x-filament::button>
                            <span x-show="rec" x-cloak class="inline-block h-2 w-24 overflow-hidden rounded bg-gray-200 dark:bg-white/10" role="meter" aria-label="{{ __('Microphone level') }}" :aria-valuenow="level">
                                <span class="block h-full bg-success-500 transition-[width] duration-75" :style="`width: ${level}%`"></span>
                            </span>
                            <x-filament::button size="sm" x-show="rec" x-cloak x-on:click="stop()" color="danger" icon="heroicon-o-stop">
                                {{ __('Stop') }}
                            </x-filament::button>
                            @if ($url)
                                <x-filament::icon-button icon="heroicon-o-trash" color="gray" :label="__('Delete')" wire:click="deleteClip('{{ $item['key'] }}')" wire:confirm="{{ __('Delete this recording?') }}" />
                            @endif
                            <span x-show="busy" x-cloak class="text-sm text-gray-500">{{ __('Saving…') }}</span>
                            <span x-show="error" x-cloak x-text="error" class="text-sm text-danger-600"></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
