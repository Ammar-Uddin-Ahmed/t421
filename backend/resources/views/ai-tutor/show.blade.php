<x-layouts.app :title="$conversation['title']">
    {{-- One AI conversation. Every AI turn carries the AI label; answers show their numbered sources; refusals are fixed
         texts; "report this answer" goes to Admin > Safety (docs/research/43 s3 step 6). --}}
    <div class="mx-auto max-w-[860px] px-4 py-10 sm:px-8">
        <a href="{{ route('ai-tutor.index') }}" class="text-[14px] font-semibold">{{ __('ai.back') }}</a>
        <div class="mt-3 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-[28px] font-semibold leading-[1.15] tracking-[-0.02em]" dir="auto">{{ $conversation['title'] }}</h1>
                <p class="text-[14px] text-ink2">{{ __('ai.modes.'.$conversation['mode']) }}</p>
            </div>
            <form method="POST" action="{{ route('ai-tutor.destroy', $conversation['id']) }}" onsubmit="return confirm(@js(__('ai.delete_confirm')))">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-4 text-[14px] font-semibold" data-testid="ai-delete">{{ __('ai.delete') }}</button>
            </form>
        </div>
        <p class="mt-4 rounded-2xl bg-sunk px-4 py-3 text-[14.5px] font-medium" role="note" data-testid="ai-banner">{{ __('ai.banner') }}</p>

        @if (session('status'))
            <p class="mt-5 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status">{{ session('status') }}</p>
        @endif

        <livewire:ai-tutor-conversation :conversation-id="$conversation['id']" />
    </div>
</x-layouts.app>
