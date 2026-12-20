<x-layouts.app :title="__('Ask a parent to set up Lisan')">
    {{-- D-5: shown after the sign-up age question when a parent or guardian needs to set up the learner. No cut-off is named. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-7 sm:p-10" role="status">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="group" class="h-6 w-6" /></span>
                <h1 class="mt-5 text-[30px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('Ask a parent to set up Lisan') }}</h1>
                <p class="mt-3 text-[15.5px] text-ink2">{{ __('A parent or guardian needs to set up your learning on Lisan. They create their own account and add you to it.') }}</p>
                @feature('parent_registration')
                    <a href="{{ route('register.parent') }}" class="btn-gold mt-7 inline-flex min-h-[52px] items-center gap-2 rounded-full px-7 text-[15.5px] font-semibold no-underline">{{ __('For parents: create a parent account') }}</a>
                @else
                    <p class="mt-6 rounded-2xl bg-sunk px-4 py-3 text-[14.5px] text-ink2">{{ __('Parent accounts are not open yet. Please check back soon.') }}</p>
                @endfeature
            </div>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[480px]" />
    </div>
</x-layouts.app>
