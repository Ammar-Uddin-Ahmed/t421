<x-layouts.learner :title="__('For grown-ups')">
    {{-- Kids hand-over: leaving kids mode needs the parent's password. --}}
    <div class="bg-kids-ground">
        <div class="mx-auto max-w-[520px] px-4 pb-20 pt-10 sm:px-8">
            <a href="{{ route('kids.home') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[15px] font-semibold no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Back to kids mode') }}</a>
            <section class="mt-4 rounded-[32px] bg-card p-6 shadow-[0_6px_0_var(--kids-shadow)]">
                <h1 class="text-[26px] font-semibold leading-tight">{{ $then === 'add-course' ? __('Add a course') : __('For grown-ups') }}</h1>
                <p class="mt-2 text-[16px] text-ink2">{{ $then === 'add-course' ? __('Grown-ups only: enter your parent account password to choose a course for :name.', ['name' => $child->nickname]) : __('Enter your parent account password to leave kids mode.') }}</p>
                <form method="POST" action="{{ route('kids.grown-ups.exit') }}" class="mt-5 space-y-4">
                    @csrf
                    @if ($then)<input type="hidden" name="then" value="{{ $then }}">@endif
                    <x-ui.text-field name="password" type="password" autocomplete="current-password" :label="__('Parent password')" :error="$errors->first('password')" required />
                    <button type="submit" data-testid="kids-exit" class="btn-gold inline-flex min-h-[52px] w-full cursor-pointer items-center justify-center rounded-full px-6 text-[16px] font-semibold focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)]">{{ $then === 'add-course' ? __('Continue') : __('Leave kids mode') }}</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.learner>
