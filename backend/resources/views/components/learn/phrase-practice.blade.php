@props(['practice', 'layout' => 'card'])
{{-- Web-3 speaking lesson, listen-and-read mode. Reviewed (published) content only; scoring and the microphone are Later.
     $practice = ['accents' => [['code', 'label']], 'default' => code, 'phrases' => [['id', 'meaning', 'tip', 'fallback' => code,
       'variants' => [code => ['text_ar', 'transliteration', 'audio_url', 'reviewer' => ['name', 'credential'], 'words' => [['text_ar', 'gloss']]]]]]]
     layout: card (default, one large card; the dev preview) or lesson (the lesson page redesign: a practice card, then word by word as
     its own full-width card with a grid of word tiles, then the tip). Both layouts share the same data, state and actions.
     Switching accent is client-side only. Leaving a phrase (Next, Previous, Finish) posts completion once per phrase per page view to $practice['completeUrl'] (URL with the word PHRASE for the id); failures are ignored. No praise. --}}
@php
    $accents = $practice['accents'];
    $segments = collect($accents)->map(fn ($a) => ['label' => $a['label'], 'value' => $a['code'], 'selected' => $a['code'] === $practice['default']])->all();
    $inLesson = $layout === 'lesson';
    $iconButton = 'flex h-16 w-16 items-center justify-center rounded-full bg-[var(--accent-t)] text-[var(--accent-ink)] ring-1 ring-[color-mix(in_srgb,var(--gold)_45%,transparent)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:cursor-not-allowed disabled:opacity-50';
@endphp
<section aria-labelledby="practice-title" @class(['mt-6' => ! $inLesson, 'grid gap-5' => $inLesson])
    x-data="{
        accents: @js($accents),
        phrases: @js($practice['phrases']),
        accent: @js($practice['default']),
        index: 0,
        tips: true,
        get phrase() { return this.phrases[this.index]; },
        get shownCode() { return this.phrase.variants[this.accent] ? this.accent : this.phrase.fallback; },
        get variant() { return this.phrase.variants[this.shownCode]; },
        get fellBack() { return this.shownCode !== this.accent; },
        label(code) { return (this.accents.find(a => a.code === code) || {}).label || code; },
        others() { return this.accents.filter(a => a.code !== this.shownCode && this.phrase.variants[a.code]); },
        reviewer() { const r = this.variant.reviewer; if (!r || !r.name) { return ''; } return @js(__('Reviewed by :name')).replace(':name', '⁨' + r.name + '⁩') + (r.credential ? ', ' + r.credential : ''); },
        completeUrl: @js($practice['completeUrl'] ?? null),
        csrf: @js(csrf_token()),
        recorded: {},
        finished: false,
        record(p) {
            if (! this.completeUrl || this.recorded[p.id]) { return; }
            this.recorded[p.id] = true;
            try { fetch(this.completeUrl.replace('PHRASE', p.id), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => {}); } catch (e) {}
        },
        finish() { this.record(this.phrase); this.finished = true; },
        go(step) { this.record(this.phrase); this.index = Math.max(0, Math.min(this.phrases.length - 1, this.index + step)); },
        play(rate) { const el = this.$refs.audio; if (!el) { return; } el.playbackRate = rate; el.currentTime = 0; el.play(); }
    }">
    @if ($inLesson)
    @php
        $roundButton = 'flex h-[52px] w-[52px] items-center justify-center rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2 focus-visible:ring-offset-gold-t disabled:cursor-not-allowed disabled:opacity-50';
    @endphp
    <div class="card-lift rounded-2xl p-[22px]">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <h2 id="practice-title" class="text-[18px] font-semibold leading-snug">{{ __('Practise phrases') }} · {{ __('Listen and read') }}</h2>
            <span class="text-[14px] text-ink2 tabular-nums" x-text="@js(__('Step :n of :m')).replace(':n', index + 1).replace(':m', phrases.length)"></span>
        </div>
        <div class="mt-2.5 flex gap-1.5" role="progressbar" aria-label="{{ __('Practise phrases') }}" aria-valuemin="1" x-bind:aria-valuemax="phrases.length" x-bind:aria-valuenow="index + 1">
            <template x-for="(p, i) in phrases" :key="i"><i class="block h-[5px] flex-1 rounded-full" x-bind:class="i <= index ? 'bg-gold' : 'bg-line'"></i></template>
        </div>

        <div class="mt-[18px] rounded-[14px] border border-line bg-gold-t px-4 py-[26px] text-center">
            <div aria-live="polite">
                <span class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-[var(--accent-t)] px-2.5 py-1 text-[12px] text-ink2" x-show="reviewer()"><x-ui.icon name="shield-check" class="h-3.5 w-3.5 flex-none text-[var(--accent-ink)]" /><span x-text="reviewer()"></span></span>
                <p lang="ar" dir="rtl" class="mt-2.5 break-words font-arabic text-[clamp(40px,8vw,64px)] font-semibold leading-[1.4]" x-text="variant.text_ar"></p>
                <p class="text-[17px] italic text-gold-d" x-show="variant.transliteration" x-text="variant.transliteration"></p>
                <p class="text-[18px] font-semibold" x-text="phrase.meaning"></p>
                <p class="mt-1 text-[13px] text-ink2" x-show="fellBack" x-text="@js(__('Not yet reviewed in this accent. Showing :accent.')).replace(':accent', label(shownCode))"></p>
            </div>

            <div class="mt-[18px] flex flex-wrap items-center justify-center gap-2.5" x-show="accents.length > 1">
                <span class="text-[14px] text-ink2">{{ __('Hear it in') }}</span>
                <x-ui.segmented :items="$segments" :label="__('Hear it in')" class="max-w-full flex-wrap !rounded-full !bg-[var(--accent-t)] [&>button]:!rounded-full max-sm:w-full sm:[&>button]:!flex-none sm:[&>button]:!px-4" x-on:segment-change="accent = $event.detail.value" />
            </div>
            <ul class="mt-2.5 flex flex-wrap items-center justify-center gap-2" x-show="others().length" aria-label="{{ __('Other accents') }}">
                <template x-for="a in others()" :key="a.code">
                    <li class="inline-flex min-h-[30px] items-center gap-1.5 rounded-full border border-line bg-card px-3 text-[13px] text-ink2"><span x-text="a.label + ':'"></span><span lang="ar" dir="rtl" class="font-arabic text-[15px] font-semibold text-ink" x-text="phrase.variants[a.code].text_ar"></span></li>
                </template>
            </ul>

            <div class="mt-4 flex items-start justify-center gap-[22px]">
                <div class="flex flex-col items-center gap-1">
                    <button type="button" class="{{ $roundButton }} bg-[var(--accent-d)] text-gold" x-bind:disabled="! variant.audio_url" x-on:click="play(1)" aria-label="{{ __('Listen') }}"><x-ui.icon name="speaker" class="h-6 w-6" /></button>
                    <span class="text-[13px] text-ink2">{{ __('Listen') }}</span>
                </div>
                <div class="flex flex-col items-center gap-1">
                    <button type="button" class="{{ $roundButton }} bg-[var(--accent-t)] text-[var(--accent-ink)] ring-1 ring-line2" x-bind:disabled="! variant.audio_url" x-on:click="play(0.65)" aria-label="{{ __('Slow down') }}"><x-ui.icon name="gauge" class="h-6 w-6" /></button>
                    <span class="text-[13px] text-ink2">{{ __('Slow down') }}</span>
                </div>
            </div>
            <p class="mt-3 text-[13px] text-ink2" x-show="! variant.audio_url">{{ __('No audio yet') }}</p>
        </div>
        <template x-if="variant.audio_url"><audio x-ref="audio" x-bind:src="variant.audio_url" preload="none"></audio></template>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <x-ui.button variant="quiet" icon="chevron" class="!rounded-full [&>svg]:rotate-180 rtl:[&>svg]:rotate-0" x-bind:disabled="index === 0" x-on:click="go(-1)" x-bind:class="index === 0 && 'cursor-not-allowed opacity-50'">{{ __('Previous phrase') }}</x-ui.button>
            <x-ui.button variant="gold" iconEnd="chevron" class="!rounded-full rtl:[&>svg:last-child]:rotate-180" x-bind:disabled="finished || (index === phrases.length - 1 && ! completeUrl)" x-on:click="index === phrases.length - 1 ? finish() : go(1)" x-bind:class="(finished || (index === phrases.length - 1 && ! completeUrl)) && 'cursor-not-allowed opacity-50'"><span x-text="index === phrases.length - 1 ? @js(__('Finish')) : @js(__('Next phrase'))">{{ __('Next phrase') }}</span></x-ui.button>
        </div>
    </div>

    <div class="card-lift rounded-2xl p-[22px]" x-show="variant.words && variant.words.length">
        <h3 class="text-[18px] font-semibold">{{ __('Word by word') }}</h3>
        <ul class="mt-3 grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-2.5">
            <template x-for="(w, i) in variant.words" :key="i">
                <li class="flex min-h-[52px] items-center justify-between gap-2 rounded-xl bg-gold-t px-3.5 py-3">
                    <span lang="ar" dir="rtl" class="font-arabic text-[22px] font-semibold leading-tight" x-text="w.text_ar"></span>
                    <span class="text-end text-[14px] text-ink2" x-text="w.gloss"></span>
                </li>
            </template>
        </ul>
        <p class="mt-3 text-[13px] text-ink2">{{ __('Word meanings checked by the reviewer.') }}</p>
    </div>

    <div class="wash-gold frame-gold rounded-2xl p-[22px]" x-show="tips && phrase.tip">
        <div class="flex items-center gap-3"><span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-card text-gold-x"><x-ui.icon name="bulb" class="h-5 w-5" /></span><h3 class="flex-1 text-[16px] font-semibold">{{ __('Optional grammar tip') }}</h3></div>
        <p class="mt-3 text-[14px]" x-text="phrase.tip"></p>
        <p class="mt-1 text-[13px] text-ink2">{{ __('This tip never blocks your progress.') }}</p>
        <x-ui.button variant="link" size="sm" class="mt-1" x-on:click="tips = false">{{ __('Skip tips') }}</x-ui.button>
    </div>
    @else
    <div class="card-lift relative overflow-hidden rounded-[32px] p-5 sm:p-10">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <h2 id="practice-title" class="ornament ornament-start text-[12px] font-semibold uppercase leading-snug tracking-[0.1em]">{{ __('Practise phrases') }} · {{ __('Listen and read') }}</h2>
            <span class="ms-auto text-[13px] text-ink2 tabular-nums" x-text="@js(__('Step :n of :m')).replace(':n', index + 1).replace(':m', phrases.length)"></span>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-track" role="progressbar" aria-label="{{ __('Practise phrases') }}" aria-valuemin="1" x-bind:aria-valuemax="phrases.length" x-bind:aria-valuenow="index + 1">
            <i class="block h-full rounded-full bg-[var(--accent)]" x-bind:style="'width:' + ((index + 1) / phrases.length * 100) + '%'"></i>
        </div>

        <div class="wash-gold frame-gold mx-auto rounded-[28px] mt-6 flex max-w-[640px] flex-col items-center gap-4 px-6 pb-8 pt-12 text-center" aria-live="polite">
            <x-ui.chip tone="ind" icon="shield-check" class="max-w-full !whitespace-normal py-1.5 text-center" x-show="reviewer()"><span x-text="reviewer()"></span></x-ui.chip>
            <p lang="ar" dir="rtl" class="font-arabic text-[44px] font-semibold leading-[1.3] sm:text-[64px] lg:text-[80px]" x-text="variant.text_ar"></p>
            <div class="flex flex-col items-center gap-1">
                <p class="text-[19px] italic text-ink2 sm:text-[21px]" x-show="variant.transliteration" x-text="variant.transliteration"></p>
                <p class="text-[20px] font-semibold sm:text-[23px]" x-text="phrase.meaning"></p>
            </div>
            <p class="text-[13px] text-ink2" x-show="fellBack" x-text="@js(__('Not yet reviewed in this accent. Showing :accent.')).replace(':accent', label(shownCode))"></p>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-center gap-x-3 gap-y-2" x-show="accents.length > 1">
            <span class="text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Hear it in') }}</span>
            <x-ui.segmented :items="$segments" :label="__('Hear it in')" class="max-w-full flex-wrap" x-on:segment-change="accent = $event.detail.value" />
        </div>
        <ul class="mt-3 flex flex-wrap items-center justify-center gap-2" x-show="others().length" aria-label="{{ __('Other accents') }}">
            <template x-for="a in others()" :key="a.code">
                <li class="inline-flex min-h-[30px] items-center gap-1.5 rounded-full bg-sunk px-3 text-[13px] text-ink2"><span x-text="a.label + ':'"></span><span lang="ar" dir="rtl" class="font-arabic font-semibold text-ink" x-text="phrase.variants[a.code].text_ar"></span></li>
            </template>
        </ul>

        <div class="mt-6 flex items-start justify-center gap-9">
            <div class="flex flex-col items-center gap-2">
                <button type="button" class="{{ $iconButton }}" x-bind:disabled="! variant.audio_url" x-on:click="play(1)" aria-label="{{ __('Listen') }}"><x-ui.icon name="speaker" class="h-7 w-7" /></button>
                <span class="text-[13px] text-ink2">{{ __('Listen') }}</span>
            </div>
            <div class="flex flex-col items-center gap-2">
                <button type="button" class="{{ $iconButton }}" x-bind:disabled="! variant.audio_url" x-on:click="play(0.65)" aria-label="{{ __('Slow down') }}"><x-ui.icon name="gauge" class="h-7 w-7" /></button>
                <span class="text-[13px] text-ink2">{{ __('Slow down') }}</span>
            </div>
        </div>
        <p class="mt-3 text-center text-[13px] text-ink2" x-show="! variant.audio_url">{{ __('No audio yet') }}</p>
        <template x-if="variant.audio_url"><audio x-ref="audio" x-bind:src="variant.audio_url" preload="none"></audio></template>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <x-ui.button variant="quiet" icon="chevron" class="!rounded-full [&>svg]:rotate-180 rtl:[&>svg]:rotate-0" x-bind:disabled="index === 0" x-on:click="go(-1)" x-bind:class="index === 0 && 'cursor-not-allowed opacity-50'">{{ __('Previous phrase') }}</x-ui.button>
            <x-ui.button variant="gold" iconEnd="chevron" class="!rounded-full rtl:[&>svg:last-child]:rotate-180" x-bind:disabled="finished || (index === phrases.length - 1 && ! completeUrl)" x-on:click="index === phrases.length - 1 ? finish() : go(1)" x-bind:class="(finished || (index === phrases.length - 1 && ! completeUrl)) && 'cursor-not-allowed opacity-50'"><span x-text="index === phrases.length - 1 ? @js(__('Finish')) : @js(__('Next phrase'))">{{ __('Next phrase') }}</span></x-ui.button>
        </div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="card-lift rounded-[24px] p-5" x-show="variant.words && variant.words.length">
            <h3 class="text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Word by word') }}</h3>
            <ul class="mt-2">
                <template x-for="(w, i) in variant.words" :key="i">
                    <li class="flex min-h-[52px] items-center gap-3 border-t border-line first:border-t-0">
                        <span lang="ar" dir="rtl" class="w-16 flex-none font-arabic text-[24px] font-semibold" x-text="w.text_ar"></span>
                        <span class="flex-1" x-text="w.gloss"></span>
                    </li>
                </template>
            </ul>
            <p class="mt-2 text-[13px] text-ink2">{{ __('Word meanings checked by the reviewer.') }}</p>
        </div>

        <div class="wash-gold frame-gold rounded-[24px] p-5" x-show="tips && phrase.tip">
            <div class="flex items-center gap-3"><span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-card text-gold-x"><x-ui.icon name="bulb" class="h-5 w-5" /></span><h3 class="flex-1 text-[16px] font-semibold">{{ __('Optional grammar tip') }}</h3></div>
            <p class="mt-3 text-[14px]" x-text="phrase.tip"></p>
            <p class="mt-1 text-[13px] text-ink2">{{ __('This tip never blocks your progress.') }}</p>
            <x-ui.button variant="link" size="sm" class="mt-1" x-on:click="tips = false">{{ __('Skip tips') }}</x-ui.button>
        </div>
    </div>
    @endif
</section>
