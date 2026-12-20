<x-layouts.app :title="__('Create a scholar account')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- F-094: sign-up for appointed scholars. Creates a scholar login (not a learner); it opens nothing until an
         administrator registers the scholar's details and verifies them. --}}
    <div class="mx-auto max-w-[620px] px-4 py-10 sm:px-8 lg:py-14">
        <div class="card-lift rounded-[32px] p-7 sm:p-10">
            <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Scholar portal') }}</p>
            <h1 class="mt-3 text-[32px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Create a scholar account') }}</h1>
            <p class="mt-3 text-[15px] text-ink2">{{ __('For scholars appointed by Lisan to review content and answer learners\' questions. After you sign up, an administrator adds your details and checks your identity and qualifications.') }}</p>

            <form method="POST" action="{{ route('register.scholar') }}" class="mt-8 flex flex-col gap-5">
                @csrf
                <x-ui.text-field name="name" :label="__('Full name')" :value="old('name')" :error="$errors->first('name')" required autocomplete="name" />
                <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autocomplete="email" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.text-field name="password" type="password" :label="__('Password')" :error="$errors->first('password')" required autocomplete="new-password" />
                    <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
                </div>
                <label class="flex min-h-[44px] cursor-pointer items-start gap-3 text-[15px]">
                    <input type="checkbox" name="adult" value="1" class="mt-1 h-5 w-5 accent-[var(--accent)]" @checked(old('adult')) required>
                    <span>{{ __('I am 18 or older and I have been appointed as a scholar by Lisan.') }}</span>
                </label>
                @error('adult')<p class="text-[13.5px] font-medium text-bad">{{ $message }}</p>@enderror
                <button type="submit" class="btn-gold inline-flex min-h-[52px] items-center justify-center gap-2 self-start rounded-full px-7 text-[15.5px] font-semibold {{ $focus }}">{{ __('Create scholar account') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></button>
            </form>

            <p class="mt-8 border-t border-line pt-6 text-center text-[14.5px] text-ink2">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Log in') }}</a></p>
        </div>
    </div>
</x-layouts.app>
