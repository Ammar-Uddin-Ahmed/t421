<x-layouts.app :title="__('Choose a new password')">
    {{-- Reset password (design v5). Saving signs the account out on every device. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-7 sm:p-10">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Password') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Choose a new password') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('At least 8 characters. After saving, you will be signed out on every device.') }}</p>

                <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email', $email)" :error="$errors->first('email')" required autocomplete="email" />
                    <x-ui.text-field name="password" type="password" :label="__('New password')" :error="$errors->first('password')" required autocomplete="new-password" />
                    <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm the new password')" required autocomplete="new-password" />
                    <button type="submit" class="btn-gold flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Save the new password') }}</button>
                </form>
            </div>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[560px]" />
    </div>
</x-layouts.app>
