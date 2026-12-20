{{-- Child-only routing: the exits behind the Qaida player's grown-ups gate (switch child, parent area, log out). Shown
     only while child-only routing is live; the parent's password still guards switching accounts. --}}
<div class="mt-4 space-y-3 border-t border-line pt-4" data-testid="qaida-exits">
    @if ($handedOver ?? false)
        <a href="{{ route('kids.grown-ups', ['then' => 'switch']) }}" data-testid="qaida-switch-child" class="flex min-h-[56px] w-full items-center gap-2 rounded-2xl bg-sunk px-4 text-[17px] font-semibold text-ink no-underline focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)]"><x-ui.icon name="group" class="h-5 w-5" />{{ __('Switch child') }}</a>
        <a href="{{ route('kids.grown-ups') }}" data-testid="qaida-parent-area" class="flex min-h-[56px] w-full items-center gap-2 rounded-2xl bg-sunk px-4 text-[17px] font-semibold text-ink no-underline focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)]"><x-ui.icon name="home" class="h-5 w-5" />{{ __('Back to the parent area') }}</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" data-testid="qaida-logout" class="flex min-h-[56px] w-full items-center gap-2 rounded-2xl bg-sunk px-4 text-[17px] font-semibold focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)]"><x-ui.icon name="logout" class="h-5 w-5" />{{ __('Log out') }}</button>
    </form>
</div>
