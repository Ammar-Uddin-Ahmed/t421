<x-layouts.learner :title="__('Religious content')">
    {{-- Published religious content for this site (board tooling): each item opens its page with source and reviewers. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <h1 class="text-[34px] font-semibold tracking-[-0.025em]">{{ __('Religious content') }}</h1>
            <p class="mt-2 max-w-[640px] text-[15px] text-ink2">{{ __('Every item here was approved by verified scholars before it was published.') }}</p>
        </header>

        @if ($items->isEmpty())
            <p class="card-lift mt-6 rounded-[24px] p-6 text-[15px] text-ink2" data-testid="religious-content-empty">{{ __('Nothing has been published yet.') }}</p>
        @else
            <ul class="mt-6 space-y-3">
                @foreach ($items as $item)
                    <li>
                        <a href="{{ route('content.show', $item['id']) }}" class="card-lift flex items-center justify-between gap-4 rounded-[24px] px-6 py-5 no-underline hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold" data-testid="religious-content-item">
                            <span>
                                <span class="inline-flex rounded-full bg-gold-t px-3 py-0.5 text-[12.5px] font-semibold text-gold-x">{{ $item['area'] }}</span>
                                @if ($item['is_demo'])<span class="ms-2 text-[12.5px] font-semibold text-ink2">{{ __('DEMO') }}</span>@endif
                                <span class="mt-2 block text-[17px] font-semibold text-ink" dir="auto">{{ $item['title'] }}</span>
                            </span>
                            <x-ui.icon name="chevron" class="h-5 w-5 shrink-0 text-ink2 rtl:rotate-180" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.learner>
