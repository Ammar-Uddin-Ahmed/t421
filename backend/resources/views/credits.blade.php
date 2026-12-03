<x-layouts.app :title="__('About and credits')">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <h1 class="text-[28px] font-semibold leading-tight">{{ __('About and credits') }}</h1>

        <x-ui.card class="mt-6">
            <h2 class="text-lg font-semibold">{{ __('Quran text') }}</h2>
            <p class="mt-2 text-[15px]">
                <a href="{{ $sourceUrl }}" rel="noopener" class="text-teal-x underline">{{ __($creditLine) }}</a>
            </p>
            <p class="mt-2 text-[13.5px] text-ink2">{{ __('The Quran text is shown exactly as published by the Tanzil Project and is never changed.') }}</p>

            @if ($notice !== null)
                <h3 class="mt-5 text-sm font-semibold">{{ __('Copyright notice from the Tanzil data file') }}</h3>
                <blockquote dir="ltr" class="mt-2 whitespace-pre-wrap rounded-xl border-s-4 border-line bg-sunk px-4 py-3 text-[13px] text-ink2" data-quran-notice>{{ $notice }}</blockquote>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
