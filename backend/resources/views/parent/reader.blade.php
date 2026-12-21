<x-layouts.app :title="__('Quran reader').' · '.$child->nickname">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    @php($surahName = fn ($s) => $s->name_ar ?? $s->name_transliteration ?? $s->name_en ?? __('Surah :n', ['n' => $s->surah]))
    @php($savedHere = $current && $position?->surah === $current->surah ? $position->ayah : null)
    @php($hasNextPage = $current && $from + $pageSize <= $current->ayah_count)
    {{-- Quran reader for a child (web), the same reader as the app: pick a surah, read a page of ayat, listen to one ayah or
         the whole page in order, and save the place reached. Every character of Quran text comes from the imported Tanzil
         data; nothing is typed here. --}}
    <section class="relative overflow-hidden bg-[var(--ink-surface)] text-white">
        <x-star-pattern />
        <div class="relative mx-auto max-w-[1120px] px-4 pb-24 pt-6 sm:px-8">
            <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('parent.children.show', $child) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-semibold text-white/85 no-underline hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $child->nickname }}</a>
                @if ($current)
                    <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => 0]) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/30 px-4 text-[14px] font-semibold text-white no-underline hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="book" class="h-4 w-4" />{{ __('All surahs') }}</a>
                @endif
            </nav>
            @if ($current)
                <div class="mt-5 flex flex-wrap items-end justify-between gap-6">
                    <div class="space-y-2">
                        <p class="text-[12.5px] font-semibold uppercase tracking-[0.14em] text-gold-l">{{ __('Quran reader') }} · {{ __('Surah :n', ['n' => $current->surah]) }}</p>
                        <h1 class="text-[34px] font-bold leading-tight tracking-[-0.02em] sm:text-[40px]">{{ $current->name_transliteration ?? __('Surah :n', ['n' => $current->surah]) }}</h1>
                        <p class="text-[15px] text-white/80">{{ collect([$current->name_en, $current->revelation_type ? __($current->revelation_type) : null, trans_choice(':count ayah|:count ayat', $current->ayah_count)])->filter()->implode(' · ') }}</p>
                    </div>
                    <p class="quran-text text-[48px] leading-tight text-gold-l sm:text-[56px]" lang="ar" dir="rtl">{{ $surahName($current) }}</p>
                </div>
            @else
                <p class="mt-5 text-[12.5px] font-semibold uppercase tracking-[0.14em] text-gold-l">{{ __('Quran reader') }}</p>
                <h1 class="mt-2 text-[34px] font-bold leading-tight tracking-[-0.02em]">{{ __('Choose a surah') }}</h1>
            @endif
        </div>
    </section>

    <div class="relative mx-auto -mt-14 max-w-[1120px] space-y-4 px-4 pb-20 sm:px-8">
        @if (session('status'))<p class="relative z-10 flex items-center gap-2 rounded-2xl bg-card p-3 text-[14px] text-ink2 shadow-lg" role="status"><x-ui.icon name="check" class="h-4 w-4 text-ok" />{{ session('status') }}</p>@endif
        @error('reader')<p class="relative z-10 rounded-2xl bg-bad-t p-3 text-[14px] font-medium text-bad" role="alert">{{ $message }}</p>@enderror
        @unless ($hasConsent)
            <p class="relative z-10 flex items-start gap-2 rounded-2xl bg-card p-4 text-[14.5px] text-ink2 shadow-lg" role="note"><x-ui.icon name="info" class="mt-0.5 h-4 w-4 flex-none text-gold-x" /><span>{{ __('Give consent on your child\'s page to save their reading place.') }} <a href="{{ route('parent.children.show', $child) }}" class="font-semibold text-[var(--accent-ink)]">{{ __('Go to consent') }}</a></span></p>
        @endunless

        @if (! $current)
            {{-- Surah list --}}
            <ol class="relative z-10 grid gap-3 sm:grid-cols-2">
                @foreach ($surahs as $s)
                    <li>
                        <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $s->surah]) }}" class="card-lift flex min-h-[60px] items-center gap-3 rounded-[20px] px-4 py-2 text-ink no-underline {{ $focus }}">
                            <span class="grid h-9 w-9 flex-none place-items-center rounded-full border-[1.5px] border-gold text-[13px] font-semibold tabular-nums text-gold-x" aria-hidden="true">{{ $s->surah }}</span>
                            <span class="quran-text flex-1 text-[22px]" lang="ar" dir="rtl">{{ $surahName($s) }}</span>
                            <span class="sr-only">{{ __('Surah :n', ['n' => $s->surah]) }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @else
            @php($tracks = $ayat->filter(fn ($a) => isset($audio[$a->ayah]))->map(fn ($a) => ['ayah' => $a->ayah, 'url' => $audio[$a->ayah]])->values())
            @php($nextPageUrl = $hasNextPage ? route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => $from + $pageSize, 'play' => 1]) : null)
            <script>
                {{-- One player for the page: a single ayah, or every ayah in order (then on to the next page). Only one sound at a time. --}}
                window.quranPlayer = (cfg) => ({
                    tracks: cfg.tracks, total: cfg.total, playing: null, all: false, paused: false, repeat: false, player: null,
                    init() { if (cfg.autoplay && this.tracks.length) { this.$nextTick(() => this.playAll(this.tracks[0].ayah)); } },
                    get index() { return this.tracks.findIndex((t) => t.ayah === this.playing); },
                    get percent() { return this.playing ? Math.round((this.playing / this.total) * 100) : 0; },
                    start(n) {
                        const t = this.tracks.find((x) => x.ayah === n);
                        if (! t) { return; }
                        this.player ??= new Audio();
                        this.player.src = t.url;
                        this.player.onended = () => this.ended();
                        this.playing = n;
                        this.paused = false;
                        this.player.play().catch(() => { this.paused = true; });
                        if (this.all) { this.follow(n); }
                    },
                    playOne(n) { if (this.playing === n) { this.stop(); return; } this.all = false; this.start(n); },
                    playAll(n) { this.all = true; this.start(n ?? this.tracks[0]?.ayah); },
                    toggleAll() {
                        if (! this.all || this.playing === null) { this.playAll(this.playing ?? this.tracks[0]?.ayah); return; }
                        if (this.paused) { this.player.play(); this.paused = false; } else { this.player.pause(); this.paused = true; }
                    },
                    step(d) { const t = this.tracks[(this.index < 0 ? 0 : this.index + d)]; if (t) { this.all = true; this.start(t.ayah); } },
                    ended() {
                        if (this.repeat) { this.player.currentTime = 0; this.player.play(); return; }
                        if (! this.all) { this.playing = null; return; }
                        const next = this.tracks[this.index + 1];
                        if (next) { this.start(next.ayah); return; }
                        if (cfg.nextPage) { window.location = cfg.nextPage; return; }
                        this.stop();
                    },
                    stop() { this.player?.pause(); this.playing = null; this.all = false; this.paused = false; },
                    follow(n) { document.getElementById('ayah-' + n)?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); },
                });
            </script>

            <div class="relative z-10 flex flex-wrap items-start gap-6">
                {{-- F-008: one shared player; a verse plays only from a board-approved, licensed reciter edition. --}}
                <section class="min-w-0 flex-[999_1_560px] space-y-1.5 rounded-[28px] border border-[#ece4cf] bg-quran-ground px-4 pb-8 pt-6 shadow-[0_18px_40px_-20px_rgba(6,63,51,.35)] sm:px-10" aria-labelledby="quran-text-label"
                         x-data="quranPlayer(@js(['tracks' => $tracks, 'total' => $current->ayah_count, 'nextPage' => $nextPageUrl, 'autoplay' => $autoplay]))" @keydown.escape.window="stop()">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ece4cf] pb-3">
                        <h2 id="quran-text-label" class="text-[12.5px] font-semibold uppercase tracking-[0.1em] text-ink2">{{ __('Ayat :from–:to', ['from' => $from, 'to' => min($from + $pageSize - 1, $current->ayah_count)]) }}</h2>
                        @if ($reciter)<p class="text-[13px] text-ink2" data-testid="reciter-credit">{{ __('quran_study.recitation') }}: {{ $reciter['name'] }} · {{ $reciter['source']['attribution'] }}</p>@endif
                    </div>

                    {{-- Play all: every ayah on the page in order, the page following along, then on to the next page. --}}
                    <div class="sticky top-3 z-20 !mt-4 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-[20px] bg-[var(--ink-surface)] px-3.5 py-3 text-white shadow-[0_14px_30px_-16px_rgba(6,63,51,.6)]" role="region" aria-label="{{ __('Play the whole page') }}" data-testid="play-all">
                        @if ($tracks->isEmpty())
                            <span class="grid h-[52px] w-[52px] flex-none place-items-center rounded-full bg-white/10 text-white/60" aria-hidden="true"><x-ui.icon name="play-fill" class="h-5 w-5" /></span>
                            <p class="flex-1 text-[14px] text-white/85">{{ __('Recitation audio is waiting for scholar approval.') }}</p>
                        @else
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="step(-1)" :disabled="index <= 0" class="grid h-11 w-11 cursor-pointer place-items-center rounded-full bg-white/10 hover:bg-white/20 disabled:cursor-default disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-5 w-5 rotate-180 rtl:rotate-0" /><span class="sr-only">{{ __('Previous ayah') }}</span></button>
                                <button type="button" @click="toggleAll()" :aria-pressed="(all && ! paused).toString()" class="grid h-[52px] w-[52px] cursor-pointer place-items-center rounded-full bg-gold text-[#1f1606] hover:bg-gold-l focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" data-testid="play-all-toggle">
                                    <span x-show="! all || paused"><x-ui.icon name="play-fill" class="h-6 w-6" /></span><span x-cloak x-show="all && ! paused"><x-ui.icon name="pause" class="h-6 w-6" /></span>
                                    <span class="sr-only" x-text="all && ! paused ? @js(__('Pause recitation')) : @js(__('Play all ayat'))">{{ __('Play all ayat') }}</span>
                                </button>
                                <button type="button" @click="step(1)" :disabled="index >= tracks.length - 1" class="grid h-11 w-11 cursor-pointer place-items-center rounded-full bg-white/10 hover:bg-white/20 disabled:cursor-default disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /><span class="sr-only">{{ __('Next ayah') }}</span></button>
                            </div>
                            <div class="min-w-0 flex-[1_1_180px] space-y-1.5">
                                <p class="text-[13.5px] font-semibold" aria-live="polite">
                                    <span x-show="playing === null">{{ __('Play all ayat in order') }}</span>
                                    <span x-cloak x-show="playing !== null" x-text="(all ? @js(__('Playing all')) : @js(__('Playing one ayah'))) + ' · ' + @js(__('Ayah')) + ' ' + playing + ' / ' + total"></span>
                                </p>
                                <div class="h-1.5 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-label="{{ __('Surah progress') }}" aria-valuemin="0" :aria-valuemax="total" :aria-valuenow="playing ?? 0"><div class="h-full rounded-full bg-gold-l transition-[width]" :style="`width: ${percent}%`"></div></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="repeat = ! repeat" :aria-pressed="repeat.toString()" :class="repeat ? 'bg-white text-[var(--ink-surface)]' : 'border border-white/30 hover:bg-white/10'" class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="refresh" class="h-4 w-4" />{{ __('Repeat ayah') }}</button>
                                @if ($savedHere && isset($audio[$savedHere]))
                                    <button type="button" @click="playAll({{ $savedHere }})" class="inline-flex min-h-[44px] cursor-pointer items-center rounded-full border border-white/30 px-3 text-[13px] font-semibold hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Start from ayah :n', ['n' => $savedHere]) }}</button>
                                @endif
                            </div>
                        @endif
                    </div>

                    @forelse ($ayat as $a)
                        @if ($a->bismillah)
                            <p class="quran-text py-3 text-center text-[30px] text-[var(--ink-surface)] sm:text-[34px]" lang="ar" dir="rtl">{{ $a->bismillah }}</p>
                        @endif
                        @php($isSaved = session('saved_ayah') === $a->ayah || (! session()->has('saved_ayah') && $savedHere === $a->ayah))
                        <div id="ayah-{{ $a->ayah }}" :aria-current="playing === {{ $a->ayah }} ? 'true' : null"
                             :class="playing === {{ $a->ayah }} ? '!border-[var(--accent)] !bg-[var(--accent-t)]' : ''"
                             @class(['scroll-mt-28 rounded-[18px] border-[1.5px] px-3 py-3 transition-colors sm:px-4', 'border-gold bg-gold-t' => $isSaved, 'border-transparent' => ! $isSaved])>
                            <div class="flex items-start gap-3.5" dir="rtl">
                                <span class="mt-2 grid h-[38px] w-[38px] flex-none place-items-center rounded-full border-[1.5px] border-gold text-[13px] font-semibold tabular-nums text-gold-x" aria-hidden="true">{{ $a->ayah }}</span>
                                <p class="quran-text flex-1 text-[28px] leading-[2] sm:text-[32px]" lang="ar">{{ $a->text }}</p>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center justify-end gap-1.5">
                                @if ($isSaved)<span class="inline-flex items-center gap-1.5 rounded-full border border-[#e6d29e] bg-card px-2.5 py-1 text-[12.5px] font-semibold text-gold-x"><x-ui.icon name="bookmark-fill" class="h-3.5 w-3.5" />{{ __('Last place read') }}</span>@endif
                                <span x-cloak x-show="playing === {{ $a->ayah }}" class="text-[12.5px] font-semibold text-ok">{{ __('Now reciting') }}</span>
                                {{-- Recitation audio is a religious content area: no sound plays until the scholar board approves a
                                     recitation source (plan file 20, section 4). Without one the button is shown, disabled, with the reason. --}}
                                @if (isset($audio[$a->ayah]))
                                    <button type="button" data-url="{{ $audio[$a->ayah] }}" data-testid="verse-audio-{{ $a->ayah }}" @click="playOne({{ $a->ayah }})" :aria-pressed="(playing === {{ $a->ayah }}).toString()" :class="playing === {{ $a->ayah }} ? 'bg-[var(--accent)] text-white' : 'text-[var(--accent-ink)] hover:bg-[var(--accent-t)]'" class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-full {{ $focus }}">
                                        <span x-show="playing !== {{ $a->ayah }}"><x-ui.icon name="speaker" class="h-5 w-5" /></span><span x-cloak x-show="playing === {{ $a->ayah }}"><x-ui.icon name="pause" class="h-5 w-5" /></span>
                                        <span class="sr-only">{{ __('Listen to ayah :n', ['n' => $a->ayah]) }}</span>
                                    </button>
                                @else
                                    <span class="group relative inline-flex">
                                        <button type="button" aria-disabled="true" aria-describedby="audio-note-{{ $a->ayah }}" data-recitation-pending class="inline-flex min-h-[44px] min-w-[44px] cursor-not-allowed items-center justify-center rounded-full text-ink2 opacity-50 {{ $focus }}" onclick="return false"><x-ui.icon name="speaker" class="h-5 w-5" /><span class="sr-only">{{ __('Listen to ayah :n', ['n' => $a->ayah]) }}</span></button>
                                        <span id="audio-note-{{ $a->ayah }}" role="tooltip" class="pointer-events-none absolute bottom-full end-0 z-20 mb-2 hidden w-max max-w-[240px] rounded-xl bg-ink px-3 py-2 text-[12.5px] font-medium leading-snug text-white shadow-lg group-focus-within:block group-hover:block">{{ __('Recitation audio is waiting for scholar approval.') }}</span>
                                    </span>
                                @endif
                                @if ($hasConsent)
                                    <form method="POST" action="{{ route('parent.children.reader.save', $child) }}" class="flex items-center">
                                        @csrf
                                        <input type="hidden" name="surah" value="{{ $current->surah }}">
                                        <input type="hidden" name="ayah" value="{{ $a->ayah }}">
                                        <input type="hidden" name="ayah_from" value="{{ $from }}">
                                        <button type="submit" @class(['inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-full border px-3.5 text-[13.5px] font-semibold', $focus, 'border-ok-line bg-ok-t text-ok' => $isSaved, 'border-[var(--accent)] bg-card text-[var(--accent-ink)] hover:bg-[var(--accent-t)]' => ! $isSaved])><x-ui.icon :name="$isSaved ? 'bookmark-fill' : 'bookmark'" class="h-4 w-4" />{{ session('saved_ayah') === $a->ayah ? __('Place saved') : __('Save place') }}<span class="sr-only"> {{ __('at ayah :n', ['n' => $a->ayah]) }}</span></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-[15px] text-ink2">{{ __('Nothing yet.') }}</p>
                    @endforelse

                    <nav class="!mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#ece4cf] pt-5" aria-label="{{ __('Pages') }}">
                        @if ($from > 1)
                            <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => max(1, $from - $pageSize)]) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-5 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Previous page') }}</a>
                        @elseif ($previousSurah)
                            <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $previousSurah->surah]) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-5 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Surah :n', ['n' => $previousSurah->surah]) }}@if ($previousSurah->name_transliteration) · {{ $previousSurah->name_transliteration }}@endif</a>
                        @else
                            <span></span>
                        @endif
                        @if ($hasNextPage)
                            <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => $from + $pageSize]) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold no-underline {{ $focus }}">{{ __('Next page') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
                        @elseif ($nextSurah)
                            <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $nextSurah->surah]) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold no-underline {{ $focus }}">{{ __('Surah :n', ['n' => $nextSurah->surah]) }}@if ($nextSurah->name_transliteration) · {{ $nextSurah->name_transliteration }}@endif<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
                        @endif
                    </nav>
                </section>

                <aside class="min-w-0 flex-[1_1_280px] space-y-4" aria-label="{{ __('Reading progress') }}">
                    <div class="space-y-3.5 rounded-[22px] border border-[#ece4cf] bg-card p-5 shadow-[0_18px_40px_-24px_rgba(6,63,51,.35)]">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--accent-t)] text-[17px] font-bold text-[var(--accent-ink)]" aria-hidden="true">{{ mb_substr($child->nickname, 0, 1) }}</span>
                            <p class="text-[15.5px] font-bold">{{ $child->nickname }}</p>
                        </div>
                        @if ($savedHere)
                            <div class="space-y-1.5">
                                <p class="flex justify-between text-[13px] text-ink2"><span>{{ __('Place in this surah') }}</span><span class="font-semibold text-ink">{{ __('Ayah :n of :total', ['n' => $savedHere, 'total' => $current->ayah_count]) }}</span></p>
                                <div class="h-2 overflow-hidden rounded-full bg-[#eef1ef]" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $current->ayah_count }}" aria-valuenow="{{ $savedHere }}" aria-label="{{ __('Ayah :n of :total', ['n' => $savedHere, 'total' => $current->ayah_count]) }}"><div class="h-full rounded-full bg-[var(--accent)]" style="width: {{ round($savedHere / max(1, $current->ayah_count) * 100) }}%"></div></div>
                            </div>
                            <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => $savedHere - (($savedHere - 1) % $pageSize)]) }}#ayah-{{ $savedHere }}" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-full bg-[var(--accent)] text-[14px] font-semibold text-white no-underline hover:bg-[var(--accent-d)] {{ $focus }}">{{ __('Jump to last place') }}</a>
                        @else
                            <p class="text-[13.5px] text-ink2">{{ __('No place saved in this surah yet.') }}</p>
                        @endif
                    </div>
                    @if ($hasConsent)
                        <div class="space-y-2 rounded-[22px] border border-[#ece4cf] bg-card p-5">
                            <h2 class="text-[12.5px] font-semibold uppercase tracking-[0.1em] text-ink2">{{ __('How to save') }}</h2>
                            <p class="text-[14px] leading-relaxed">{{ __('When your child stops, press “Save place” on the ayah they reached. The reader opens there next time, in the app too.') }}</p>
                        </div>
                    @endif
                    <p class="flex items-start gap-2.5 rounded-[22px] border border-[#efe1b6] bg-gold-t px-5 py-4 text-[13.5px] leading-normal text-gold-x"><x-ui.icon name="info" class="mt-0.5 h-4 w-4 flex-none" />{{ __('Quran text from the Tanzil Project. Listening turns on once the scholar board approves a reciter.') }}</p>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.app>
