<x-layouts.learner :title="__('Read with me')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2';
        $name = app()->getLocale() === 'ar' && $ayah['surah_name_ar'] ? $ayah['surah_name_ar'] : $ayah['surah_name'];
    @endphp
    {{-- Kid reader (F-010): one ayah per screen, very large text, big Back and Next buttons. Text from the Tanzil import only. --}}
    <div class="bg-kids-ground">
        <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
            <a href="{{ route('kids.home') }}" class="inline-flex min-h-[48px] items-center gap-2 text-[16px] font-semibold text-ink no-underline {{ $focus }}"><x-ui.icon name="back" class="h-5 w-5 rtl:rotate-180" />{{ __('Back home') }}</a>
            <p class="mt-2 text-[17px] font-semibold text-ink2">{{ $name }} · <bdi>{{ __('Verse :n of :total', ['n' => $ayah['ayah'], 'total' => $ayah['ayah_count']]) }}</bdi></p>

            <section class="mt-4 rounded-[32px] bg-card px-6 py-12 text-center shadow-[0_6px_0_var(--kids-shadow)]" aria-label="{{ __('Verse :n', ['n' => $ayah['ayah']]) }}">
                <p lang="ar" dir="rtl" class="font-quran text-[40px] leading-[2] text-ink sm:text-[52px]" data-testid="kids-ayah">{{ $ayah['text'] }}</p>
            </section>
            {{-- F-008: listen only from a board-approved, licensed reciter edition; otherwise the reason is shown. --}}
            <div class="mt-4 flex flex-col items-center gap-2" x-data="{ playing: false, player: null, toggle() { this.player ??= new Audio(this.$refs.listen.dataset.url); if (this.playing) { this.player.pause(); this.player.currentTime = 0; this.playing = false; return; } this.player.onended = () => { this.playing = false; }; this.player.play(); this.playing = true; } }">
                @if ($ayah['audio_url'])
                    <button type="button" x-ref="listen" data-url="{{ $ayah['audio_url'] }}" data-testid="kids-listen" @click="toggle()" :aria-pressed="playing" class="inline-flex min-h-[64px] items-center justify-center gap-2 rounded-full bg-card px-8 text-[18px] font-semibold shadow-[0_4px_0_var(--kids-shadow)] {{ $focus }}">
                        <span x-show="! playing"><x-ui.icon name="speaker" class="h-6 w-6" /></span><span x-cloak x-show="playing"><x-ui.icon name="pause" class="h-6 w-6" /></span>{{ __('Listen') }}
                    </button>
                    <p class="text-[13px] text-ink2">{{ $ayah['audio_credit'] }}</p>
                @else
                    <p class="inline-flex items-center gap-2 text-[14px] text-ink2" data-testid="kids-listen-pending"><x-ui.icon name="speaker" class="h-5 w-5 opacity-50" />{{ __('Recitation audio is waiting for scholar approval.') }}</p>
                @endif
            </div>
            <p class="mt-3 text-center text-[13px] text-ink2">{{ $ayah['credit'] }}</p>

            <div class="mt-6 flex items-center justify-between gap-4">
                <form method="POST" action="{{ route('kids.read.move') }}">
                    @csrf
                    <input type="hidden" name="surah" value="{{ $ayah['surah'] }}"><input type="hidden" name="ayah" value="{{ $ayah['ayah'] - 1 }}">
                    <button type="submit" @disabled(! $ayah['has_previous']) class="inline-flex min-h-[64px] min-w-[132px] items-center justify-center gap-2 rounded-full bg-card px-6 text-[18px] font-semibold shadow-[0_4px_0_var(--kids-shadow)] disabled:opacity-40 {{ $focus }}"><x-ui.icon name="back" class="h-6 w-6 rtl:rotate-180" />{{ __('Back') }}</button>
                </form>
                <p class="flex items-center gap-2 text-[17px] font-semibold" data-testid="kids-read-count"><x-ui.icon name="star-fill" class="h-5 w-5 text-gold" />{{ trans_choice(':count verse read|:count verses read', $ayah['ayat_read'], ['count' => $ayah['ayat_read']]) }}</p>
                <form method="POST" action="{{ route('kids.read.move') }}">
                    @csrf
                    <input type="hidden" name="surah" value="{{ $ayah['has_next'] ? $ayah['surah'] : min(114, $ayah['surah'] + 1) }}"><input type="hidden" name="ayah" value="{{ $ayah['has_next'] ? $ayah['ayah'] + 1 : 1 }}">
                    <button type="submit" @disabled(! $ayah['has_next'] && $ayah['surah'] >= 114) class="btn-gold inline-flex min-h-[64px] min-w-[132px] items-center justify-center gap-2 rounded-full px-6 text-[18px] font-semibold disabled:opacity-40 {{ $focus }}">{{ $ayah['has_next'] ? __('Next') : __('Next surah') }}<x-ui.icon name="chevron" class="h-6 w-6 rtl:rotate-180" /></button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.learner>
