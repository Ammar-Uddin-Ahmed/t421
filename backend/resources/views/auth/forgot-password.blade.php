<x-layouts.app :title="__('Forgot your password?')">
    {{-- Forgot password (design v5, same card as Log in). The answer never says whether the email has an account. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-7 sm:p-10">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Password') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Forgot your password?') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('Enter your email and we will send you a link to choose a new password. The link works once and expires in 60 minutes.') }}</p>

                @if (session('status'))
                    <p class="mt-6 flex items-start gap-2 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status"><x-ui.icon name="check" class="mt-0.5 h-4 w-4 flex-none" />{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
                    @csrf
                    <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autofocus autocomplete="email" />
                    <button type="submit" class="btn-gold flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Send the reset link') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></button>
                </form>

                <div class="mt-8 border-t border-line pt-6 text-center text-[14.5px] text-ink2">
                    <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Back to log in') }}</a>
                </div>
            </div>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[560px]" />
    </div>
</x-layouts.app>
