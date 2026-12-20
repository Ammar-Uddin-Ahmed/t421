<x-layouts.learner :title="__('Switch child')">
    {{-- Switch child (child-only routing): the parent, back on their own account after their password, picks the child
         to hand the device to. The child they just left comes first. Each child opens in their own session. --}}
    <div class="bg-kids-ground min-h-screen">
        <div class="mx-auto max-w-[560px] px-4 pb-20 pt-8 sm:px-8">
            <section class="rounded-[32px] bg-card p-6 shadow-[0_6px_0_var(--kids-shadow)]" data-testid="kids-switch">
                <h1 class="text-[26px] font-semibold leading-tight">{{ __('Switch child') }}</h1>
                <p class="mt-2 text-[16px] text-ink2">{{ __('Choose who will use this device.') }}</p>
                <ul class="mt-5 space-y-3">
                    @forelse ($children as $child)
                        <li>
                            <form method="POST" action="{{ route('parent.children.kids', $child) }}">
                                @csrf
                                <button type="submit" data-testid="kids-switch-child"
                                        class="flex min-h-[64px] w-full items-center justify-between gap-3 rounded-2xl px-5 text-start text-[18px] font-semibold {{ $child->id === $from ? 'btn-gold' : 'bg-sunk' }} focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)]">
                                    <span>{{ $child->nickname }}</span>
                                    @if ($child->id === $from)<span class="text-[14px] font-medium">{{ __('Last active') }}</span>@endif
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="text-[16px] text-ink2">{{ __('No child profiles yet.') }}</li>
                    @endforelse
                </ul>
                <a href="{{ route('parent.home') }}" class="mt-5 inline-flex min-h-[48px] items-center text-[16px] font-semibold text-ink2 no-underline">{{ __('Go to the parent area') }}</a>
            </section>
        </div>
    </div>
</x-layouts.learner>
