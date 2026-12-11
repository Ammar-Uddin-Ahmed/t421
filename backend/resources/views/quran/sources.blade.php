<x-layouts.learner :title="__('quran_study.sources')">
    {{-- F-001: where every piece of the Quran app comes from. --}}
    <div class="mx-auto max-w-[900px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.sources'), 'back' => route('quran.index')])
        <p class="-mt-4 mb-6 text-ink2">{{ __('quran_study.sources_intro') }}</p>
        <section class="rounded-[24px] bg-card p-5" data-testid="text-source">
            <h2 class="text-[18px] font-semibold">{{ __('quran_study.quran_text') }}</h2>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-[14px]">
                <dt class="text-ink2">{{ __('quran_study.credit') }}</dt><dd><a href="{{ $sources['text']['url'] }}" rel="noopener" class="text-[var(--accent-ink)]">{{ $sources['text']['name'] }}</a></dd>
                <dt class="text-ink2">{{ __('quran_study.licence') }}</dt><dd>{{ $sources['text']['licence'] }}</dd>
                <dt class="text-ink2">{{ __('quran_study.riwaya') }}</dt><dd>Hafs · Uthmani</dd>
                <dt class="text-ink2">{{ __('quran_study.version') }}</dt><dd>{{ $sources['text']['version'] ?? '-' }}</dd>
                <dt class="text-ink2">{{ __('quran_study.checksum') }}</dt><dd class="break-all font-mono text-[12.5px]">{{ $sources['text']['checksum'] ?? '-' }}</dd>
            </dl>
        </section>
        <h2 class="mt-8 mb-3 text-[18px] font-semibold">{{ __('quran_study.tools') }}</h2>
        @forelse ($sources['editions'] as $e)
            <article class="mb-3 rounded-[20px] bg-card p-4">
                <p class="font-semibold">{{ $e['name'] }} <span class="text-[13px] text-ink2">({{ $e['kind'] }})</span></p>
                <p class="text-[14px] text-ink2">{{ $e['source']['name'] }}@if ($e['source']['author']) · {{ $e['source']['author'] }}@endif · {{ $e['source']['licence'] }}</p>
                <p class="text-[13.5px]">{{ $e['source']['attribution'] }}</p>
                <p class="break-all font-mono text-[12px] text-ink2">{{ $e['source']['checksum'] }}</p>
            </article>
        @empty
            @include('quran.partials.empty', ['what' => __('quran_study.translations').', '.__('quran_study.tafsir').', '.__('quran_study.reciters'), 'testid' => 'sources-empty'])
        @endforelse
        <p class="mt-4 text-[14px] text-ink2">{{ __('quran_study.tajweed_colours') }}: {{ in_array($sources['tajweed']['status'], ['approved_source', 'approved_engine'], true) ? ($sources['tajweed']['source']['name'] ?? '') : __('quran_study.tajweed_pending') }}</p>
    </div>
</x-layouts.learner>
