<x-layouts.app :title="__('Email confirmed')">
    {{-- Email confirmed (design v5): a confirmation card beside the arch brand panel. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-8 text-center sm:p-12">
                <span class="arch-sm frame-gold mx-auto grid h-24 w-20 place-items-center bg-ok-t text-ok"><x-ui.icon name="check" class="h-9 w-9" /></span>
                <p class="ornament mx-auto mt-6 text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('All set') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Email confirmed') }}</h1>
                <p class="mt-3 text-[15.5px] leading-relaxed text-ink2">{{ __('Thank you. You can return to the app and give consent for your child.') }}</p>
                <a href="{{ route('home') }}" class="btn-outline mt-8 inline-flex min-h-[52px] items-center gap-2 rounded-full px-7 text-[15px] font-semibold no-underline">{{ __('Back to home') }}</a>
            </div>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[600px]" />
    </div>
</x-layouts.app>
