<x-layouts.learner :title="__('quran_study.duas')">
    {{-- Duas and adhkar (F-023): only scholar-approved, published board content, each with its source citation. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.duas'), 'back' => route('quran.index')])
        <ul class="space-y-3" data-testid="duas">
            @forelse ($items as $item)
                <li class="rounded-[20px] bg-card p-5">
                    <h2 class="text-[17px] font-semibold">{{ $item['title'] }}</h2>
                    @if ($item['arabic'])<p class="quran-text mt-2 text-[26px]" lang="ar" dir="rtl">{{ $item['arabic'] }}</p>@endif
                    <p class="mt-2 text-[15px]" dir="auto">{{ $item['meaning'] }}</p>
                    <p class="mt-2 text-[13px] text-ink2">{{ $item['citation'] }}@if ($item['source']) · {{ $item['source'] }}@endif</p>
                </li>
            @empty
                <li class="rounded-[20px] bg-card p-5 text-ink2" data-testid="duas-empty">{{ __('quran_study.duas_empty') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts.learner>
