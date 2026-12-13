<x-layouts.learner :title="__('quran_study.surah_n', ['n' => $meta->surah]).' · '.__('quran_study.title')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    @php($layers = $data['layers'])
    {{-- Reader (F-002 to F-012). Every character of Quran text comes from the Tanzil import (or an approved riwaya edition).
         Translation, words, tajweed and audio appear only from approved, licensed editions; otherwise an honest empty state. --}}
    <div class="mx-auto max-w-[900px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.surah_n', ['n' => $meta->surah]), 'eyebrow' => $meta->name_transliteration, 'back' => route('quran.index')])

        <form method="GET" action="{{ route('quran.read', $meta->surah) }}" class="mb-4 grid gap-3 rounded-[20px] bg-card p-4 sm:grid-cols-3" aria-label="{{ __('quran_study.tools') }}">
            <input type="hidden" name="from" value="{{ $from }}">
            <label class="text-[13.5px] font-semibold">{{ __('quran_study.riwaya') }}
                <select name="riwaya" class="mt-1 block min-h-[44px] w-full rounded-xl border border-line bg-paper px-3 text-[14px]">
                    @foreach ($riwayat as $r)<option value="{{ $r['code'] }}" @selected(($options['riwaya'] ?? 'tanzil-uthmani') === $r['code'])>{{ $r['name'] }}</option>@endforeach
                </select>
            </label>
            <label class="text-[13.5px] font-semibold">{{ __('quran_study.translation') }}
                <select name="translation" class="mt-1 block min-h-[44px] w-full rounded-xl border border-line bg-paper px-3 text-[14px]" @disabled($translations === [])>
                    @forelse ($translations as $t)<option value="{{ $t['code'] }}" @selected(($options['translation'] ?? null) === $t['code'])>{{ $t['name'] }} · {{ $t['source']['author'] ?? $t['source']['name'] }}</option>@empty<option>{{ __('quran_study.no_source') }}</option>@endforelse
                </select>
            </label>
            <div class="flex items-end gap-3">
                <label class="flex min-h-[44px] items-center gap-2 text-[13.5px] font-semibold"><input type="checkbox" name="words" value="1" class="h-5 w-5" @checked($options['words'])>{{ __('quran_study.show_words') }}</label>
                <button type="submit" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}">{{ __('quran_study.save') }}</button>
            </div>
        </form>

        @if ($layers['tajweed']['status'] === 'pending_review')
            <p class="mb-4 rounded-2xl bg-card p-3 text-[14px] text-ink2" role="note" data-testid="tajweed-pending">{{ __('quran_study.tajweed_pending') }}</p>
        @elseif (in_array($layers['tajweed']['status'], ['approved_source', 'approved_engine'], true))
            <details class="mb-4 rounded-2xl bg-card p-3 text-[14px]"><summary class="min-h-[32px] cursor-pointer font-semibold">{{ __('quran_study.tajweed_legend') }}</summary>
                <ul class="mt-2 grid gap-1 sm:grid-cols-2">@foreach ($legend as $l)<li class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full" style="background: {{ $l['colour'] }}" aria-hidden="true"></span>{{ $l['name'] }}</li>@endforeach</ul>
                <a href="{{ route('quran.tajweed') }}" class="mt-2 inline-block font-semibold text-[var(--accent-ink)]">{{ __('quran_study.tajweed_course') }}</a>
            </details>
        @endif

        @if ($translations === [])
            <div class="mb-4">@include('quran.partials.empty', ['what' => __('quran_study.translation'), 'testid' => 'translation-empty'])</div>
        @endif

        <section class="rounded-[20px] bg-card p-4 mb-4" aria-labelledby="audio-label">
            <h2 id="audio-label" class="text-[15px] font-semibold">{{ __('quran_study.recitation') }}</h2>
            @if ($recitation['available'])
                <p class="text-[13.5px] text-ink2">{{ $recitation['reciter']['name'] }} · {{ $recitation['reciter']['source']['attribution'] }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-3" data-quran-player data-repeat="{{ $recitation['repeat'] }}" data-files='@json(array_column($recitation['files'], 'url'))'>
                    <audio controls preload="none" class="max-w-full" src="{{ $recitation['files'][0]['url'] ?? '' }}" aria-label="{{ __('quran_study.recitation') }}"></audio>
                    <form method="GET" action="{{ route('quran.read', $meta->surah) }}" class="flex items-center gap-2"><input type="hidden" name="from" value="{{ $from }}">
                        <label class="text-[13.5px]">{{ __('quran_study.repeat_times') }} <input type="number" name="repeat" min="1" max="{{ config('quran_study.repeat_max') }}" value="{{ $recitation['repeat'] }}" class="ms-1 min-h-[44px] w-20 rounded-xl border border-line px-2"></label>
                    </form>
                </div>
            @else
                <p class="mt-1 text-[14px] text-ink2" data-testid="audio-empty">{{ __('quran_study.no_source') }} · {{ __('Recitation audio is waiting for scholar approval.') }}</p>
            @endif
        </section>

        <section class="card-lift rounded-[28px] bg-quran-ground p-5 sm:p-8" aria-labelledby="quran-text-label">
            <p id="quran-text-label" class="mb-3 text-[12.5px] font-semibold uppercase tracking-[0.1em] text-ink2">{{ __('quran_study.quran_text') }}</p>
            @foreach ($data['verses'] as $v)
                @if ($v['bismillah'])<p class="quran-text py-3 text-center text-[28px]" lang="ar" dir="rtl">{{ $v['bismillah'] }}</p>@endif
                <article id="ayah-{{ $v['ayah'] }}" class="scroll-mt-24 border-b border-line/60 px-2 py-4 last:border-0" data-testid="ayah-{{ $v['ayah'] }}" aria-label="{{ __('quran_study.ayah_n', ['n' => $v['ayah']]) }}">
                    <div class="flex items-center gap-3" dir="rtl">
                        @include('quran.partials.ayah-text', ['verse' => $v])
                        <span class="grid h-9 w-9 flex-none place-items-center rounded-full border-[1.5px] border-gold text-[13px] font-semibold tabular-nums text-gold-x" aria-hidden="true">{{ $v['ayah'] }}</span>
                    </div>
                    @if ($v['translation'])
                        <p class="mt-2 text-[15.5px] text-ink" dir="auto" data-testid="ayah-translation"><span class="sr-only">{{ __('quran_study.translation') }}: </span>{{ $v['translation'] }}</p>
                        @if ($v['translation_footnotes'] ?? null)
                            <p class="mt-1 whitespace-pre-line text-[13px] text-ink2" dir="auto" data-testid="ayah-footnotes">{{ $v['translation_footnotes'] }}</p>
                        @endif
                    @endif
                    @if ($v['words'])
                        <ul class="mt-2 flex flex-wrap gap-2" dir="rtl" aria-label="{{ __('quran_study.words') }}">
                            @foreach ($v['words'] as $w)
                                <li class="rounded-xl bg-card px-3 py-1 text-center"><span class="block text-[18px]" lang="ar">{{ $w['text_ar'] }}</span><span class="block text-[12.5px] text-ink2" dir="ltr">{{ $w['meaning'] }}@if ($w['root']) · {{ $w['root'] }}@endif</span></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                        @if ($v['has_kids_explanation'])<span class="rounded-full bg-gold-t px-3 py-1 text-[12.5px] font-semibold">{{ __('quran_study.kids_explanation') }}</span>@endif
                        <a href="{{ route('quran.tafsir', [$meta->surah, $v['ayah']]) }}" class="inline-flex min-h-[44px] items-center rounded-full px-3 text-[13px] font-semibold text-[var(--accent-ink)] {{ $focus }}">{{ __('quran_study.tafsir') }}<span class="sr-only"> {{ __('quran_study.ayah_n', ['n' => $v['ayah']]) }}</span></a>
                        @if ($v['bookmarked'])
                            <form method="POST" action="{{ route('quran.bookmarks.delete', [$meta->surah, $v['ayah']]) }}">@csrf @method('DELETE')
                                <button type="submit" class="inline-flex min-h-[44px] items-center gap-1 rounded-full px-3 text-[13px] font-semibold text-ok {{ $focus }}"><x-ui.icon name="bookmark" class="h-4 w-4" />{{ __('quran_study.bookmarked') }}<span class="sr-only"> · {{ __('quran_study.remove_bookmark') }}</span></button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('quran.bookmarks.save') }}">@csrf
                                <input type="hidden" name="surah" value="{{ $meta->surah }}"><input type="hidden" name="ayah" value="{{ $v['ayah'] }}">
                                <button type="submit" class="inline-flex min-h-[44px] items-center gap-1 rounded-full px-3 text-[13px] font-semibold text-[var(--accent-ink)] {{ $focus }}"><x-ui.icon name="bookmark" class="h-4 w-4" />{{ __('quran_study.bookmark') }}<span class="sr-only"> {{ __('quran_study.ayah_n', ['n' => $v['ayah']]) }}</span></button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
            <p class="mt-4 text-[12.5px] text-ink2">{{ $layers['riwaya'] ? $layers['riwaya']['source']['attribution'] : config('quran.credit_line') }}@if ($layers['translation']) · {{ $layers['translation']['source']['attribution'] }}@endif</p>
        </section>

        <nav class="mt-6 flex flex-wrap items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
            @if ($from > 1)
                <a href="{{ route('quran.read', ['surah' => $meta->surah, 'from' => max(1, $from - $pageSize)] + array_filter($options)) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.previous') }}</a>
            @else<span></span>@endif
            @if ($to < $meta->ayah_count)
                <a href="{{ route('quran.read', ['surah' => $meta->surah, 'from' => $to + 1] + array_filter($options)) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.next') }}</a>
            @endif
        </nav>
    </div>
</x-layouts.learner>
