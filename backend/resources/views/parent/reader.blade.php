<x-layouts.app :title="__('Quran reader').' · '.$child->nickname">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    @php($surahName = fn ($s) => $s->name_ar ?? $s->name_transliteration ?? $s->name_en ?? __('Surah :n', ['n' => $s->surah]))
    {{-- Quran reader for a child (web), the same reader as the app: pick a surah, read a page of ayat, and save the place
         reached. Every character of Quran text comes from the imported Tanzil data; nothing is typed here. --}}
    <section class="relative overflow-hidden bg-[var(--accent)] text-white">
        <x-star-pattern />
        <div class="relative mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
            <div><a href="{{ route('parent.children.show', $child) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-semibold text-white/80 no-underline hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $child->nickname }}</a></div>
            <p class="ornament ornament-start mt-4 text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Quran reader') }}</p>
            @if ($current)
                <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
                    <h1 class="text-[30px] font-semibold leading-tight tracking-[-0.02em]">{{ __('Surah :n', ['n' => $current->surah]) }}</h1>
                    <p class="quran-text text-[34px]" lang="ar" dir="rtl">{{ $surahName($current) }}</p>
                </div>
            @else
                <h1 class="mt-2 text-[30px] font-semibold leading-tight tracking-[-0.02em]">{{ __('Choose a surah') }}</h1>
            @endif
        </div>
    </section>

    <div class="relative mx-auto -mt-12 max-w-[860px] space-y-4 px-4 pb-20 sm:px-8">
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
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => 0]) }}" class="btn-outline inline-flex min-h-[44px] items-center gap-2 rounded-full bg-card px-5 text-[14px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="book" class="h-4 w-4" />{{ __('Choose a surah') }}</a>
                @if ($hasConsent)<p class="rounded-full bg-card px-4 py-2 text-[13.5px] text-ink2 shadow-sm">{{ __('Press “Save place” on the ayah your child reached.') }}</p>@endif
            </div>

            {{-- F-008: one shared player; a verse plays only from a board-approved, licensed reciter edition. --}}
            <section class="card-lift relative z-10 rounded-[28px] bg-quran-ground p-5 sm:p-8" aria-labelledby="quran-text-label"
                     x-data="{ playing: null, player: null, toggle(n, url) { this.player ??= new Audio(); if (this.playing === n) { this.player.pause(); this.playing = null; return; } this.player.src = url; this.player.onended = () => { this.playing = null; }; this.player.play(); this.playing = n; } }">
                <p id="quran-text-label" class="mb-3 text-[12.5px] font-semibold uppercase tracking-[0.1em] text-ink2">{{ __('Quran text') }}</p>
                @if ($reciter)<p class="mb-3 text-[13px] text-ink2" data-testid="reciter-credit">{{ __('quran_study.recitation') }}: {{ $reciter['name'] }} · {{ $reciter['source']['attribution'] }}</p>@endif
                @forelse ($ayat as $a)
                    @if ($a->bismillah)
                        <p class="quran-text py-3 text-center text-[28px]" lang="ar" dir="rtl">{{ $a->bismillah }}</p>
                    @endif
                    <div id="ayah-{{ $a->ayah }}" @class(['scroll-mt-24 rounded-2xl px-3 py-3', 'bg-gold-t' => session('saved_ayah') === $a->ayah || (! session()->has('saved_ayah') && $position?->surah === $current->surah && $position?->ayah === $a->ayah)])>
                        <div class="flex items-center gap-3" dir="rtl">
                            <p class="quran-text flex-1 text-[28px]" lang="ar">{{ $a->text }}</p>
                            <span class="grid h-9 w-9 flex-none place-items-center rounded-full border-[1.5px] border-gold text-[13px] font-semibold tabular-nums text-gold-x" aria-hidden="true">{{ $a->ayah }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-end gap-3">
                            {{-- Recitation audio is a religious content area: no sound plays until the scholar board approves a
                                 recitation source (plan file 20, section 4). Without one the button is shown, disabled, with the reason. --}}
                            @if (isset($audio[$a->ayah]))
                                <button type="button" data-url="{{ $audio[$a->ayah] }}" data-testid="verse-audio-{{ $a->ayah }}" @click="toggle({{ $a->ayah }}, $el.dataset.url)" :aria-pressed="playing === {{ $a->ayah }}" :class="playing === {{ $a->ayah }} ? 'bg-gold-t text-gold-x' : 'text-[var(--accent-ink)] hover:bg-[var(--accent-t)]'" class="inline-flex min-h-[36px] min-w-[36px] cursor-pointer items-center justify-center rounded-full {{ $focus }}">
                                    <span x-show="playing !== {{ $a->ayah }}"><x-ui.icon name="speaker" class="h-5 w-5" /></span><span x-cloak x-show="playing === {{ $a->ayah }}"><x-ui.icon name="pause" class="h-5 w-5" /></span>
                                    <span class="sr-only">{{ __('Listen to ayah :n', ['n' => $a->ayah]) }}</span>
                                </button>
                            @else
                            <span class="group relative inline-flex">
                                <button type="button" aria-disabled="true" aria-describedby="audio-note-{{ $a->ayah }}" data-recitation-pending class="inline-flex min-h-[36px] min-w-[36px] cursor-not-allowed items-center justify-center rounded-full text-ink2 opacity-50 {{ $focus }}" onclick="return false"><x-ui.icon name="speaker" class="h-5 w-5" /><span class="sr-only">{{ __('Listen to ayah :n', ['n' => $a->ayah]) }}</span></button>
                                <span id="audio-note-{{ $a->ayah }}" role="tooltip" class="pointer-events-none absolute bottom-full end-0 z-20 mb-2 hidden w-max max-w-[240px] rounded-xl bg-ink px-3 py-2 text-[12.5px] font-medium leading-snug text-white shadow-lg group-focus-within:block group-hover:block">{{ __('Recitation audio is waiting for scholar approval.') }}</span>
                            </span>
                            @endif
                            @if ($hasConsent)
                                <form method="POST" action="{{ route('parent.children.reader.save', $child) }}" class="flex items-center gap-3">
                                    @csrf
                                    <input type="hidden" name="surah" value="{{ $current->surah }}">
                                    <input type="hidden" name="ayah" value="{{ $a->ayah }}">
                                    <input type="hidden" name="ayah_from" value="{{ $from }}">
                                    @if (session('saved_ayah') === $a->ayah)<span class="text-[13px] font-semibold text-ok">{{ __('Place saved') }}</span>@endif
                                    <button type="submit" class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold text-[var(--accent-ink)] hover:bg-[var(--accent-t)] {{ $focus }}"><x-ui.icon name="bookmark" class="h-4 w-4" />{{ __('Save place') }}<span class="sr-only"> {{ __('at ayah :n', ['n' => $a->ayah]) }}</span></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-[15px] text-ink2">{{ __('Nothing yet.') }}</p>
                @endforelse
            </section>

            <nav class="relative z-10 flex flex-wrap items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
                @if ($from > 1)
                    <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => max(1, $from - $pageSize)]) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-6 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Previous page') }}</a>
                @else
                    <span></span>
                @endif
                @if ($from + $pageSize <= $current->ayah_count)
                    <a href="{{ route('parent.children.reader', ['child' => $child, 'surah' => $current->surah, 'from' => $from + $pageSize]) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold no-underline {{ $focus }}">{{ __('Next page') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
                @endif
            </nav>
        @endif
    </div>
</x-layouts.app>
