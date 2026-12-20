<x-layouts.learner :title="__('Arabic alphabet')">
    {{-- Alphabet on-ramp (F-033): 28 letters with names, sounds and the four written forms. Plain language data. --}}
    <div class="mx-auto max-w-[1100px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Start here') }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Arabic alphabet') }}</h1>
            <p class="mt-2 max-w-[640px] text-[15px] text-ink2">{{ __('Arabic is written from right to left. Most letters join the next one and change shape: alone, at the start, in the middle or at the end of a word. Six letters never join the letter after them.') }}</p>
        </header>

        <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($letters as $l)
                <li class="card-lift rounded-[24px] p-5" data-testid="letter-{{ $l['position'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-[56px] leading-none" lang="ar" dir="rtl" aria-hidden="true">{{ $l['letter'] }}</span>
                        <span class="text-end">
                            <span class="block text-[16px] font-semibold">{{ $l['name_en'] }} · <span lang="ar">{{ $l['name_ar'] }}</span></span>
                            <span class="block text-[13.5px] text-ink2">{{ __('Sounds like :hint', ['hint' => $l['hint']]) }}</span>
                            <span class="block text-[13.5px] text-ink2">{{ __('Written as :t', ['t' => $l['transliteration']]) }}</span>
                        </span>
                    </div>
                    <table class="mt-4 w-full text-center">
                        <caption class="sr-only">{{ __('Forms of :name', ['name' => $l['name_en']]) }}</caption>
                        <thead class="text-[12px] text-ink2"><tr>
                            <th scope="col" class="font-medium">{{ __('Alone') }}</th><th scope="col" class="font-medium">{{ __('Start') }}</th>
                            <th scope="col" class="font-medium">{{ __('Middle') }}</th><th scope="col" class="font-medium">{{ __('End') }}</th>
                        </tr></thead>
                        <tbody><tr class="text-[28px]" lang="ar">
                            <td>{{ $l['forms']['isolated'] }}</td><td>{{ $l['forms']['initial'] }}</td><td>{{ $l['forms']['medial'] }}</td><td>{{ $l['forms']['final'] }}</td>
                        </tr></tbody>
                    </table>
                    @unless ($l['joins_next'])<p class="mt-2 text-[12.5px] font-medium text-gold-d">{{ __('Does not join the next letter') }}</p>@endunless
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts.learner>
