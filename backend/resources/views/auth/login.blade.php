<x-layouts.app :title="__('Log in')">
    {{-- Log in (design v5): form card beside the arch brand panel. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-7 sm:p-10">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Log in') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Welcome back') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('Log in to continue learning.') }}</p>

                @if (session('status'))
                    <p class="mt-6 flex items-start gap-2 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status"><x-ui.icon name="check" class="mt-0.5 h-4 w-4 flex-none" />{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                    @csrf
                    <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autofocus autocomplete="email" />
                    <x-ui.text-field name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
                    <p class="-mt-2 text-end"><a href="{{ route('password.request') }}" class="inline-flex min-h-[44px] items-center text-[14.5px] font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Forgot your password?') }}</a></p>
                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-[15px]"><input type="checkbox" name="remember" class="h-5 w-5 rounded accent-[var(--accent)]"> {{ __('Remember me') }}</label>
                    <button type="submit" class="btn-gold flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Log in') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></button>
                </form>

                <div class="mt-8 border-t border-line pt-6 text-center text-[14.5px] text-ink2">
                    {{ __('New to Lisan?') }} <a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Create an account') }}</a>
                    @feature('parent_registration')
                    <span class="mx-1" aria-hidden="true">·</span>
                    <a href="{{ route('register.parent') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Parent sign-up') }}</a>
                    @endfeature
                </div>
            </div>

            @if (app()->environment('local'))
                <div class="mx-auto mt-6 w-full max-w-[520px] rounded-2xl border border-dashed border-line2 p-4 text-[13px] text-ink2">
                    <p class="font-semibold text-ink">{{ __('Demo student accounts') }} <span class="font-normal">(password: <code>password</code>)</span></p>
                    <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2" dir="ltr">
                        <li>student@lisan.test</li><li>imran@lisan.test</li><li>amina@lisan.test</li><li>david@lisan.test</li>
                    </ul>
                    <p class="mt-3">{{ __('Staff sign in at') }} <a href="{{ url('/admin/login') }}" class="font-semibold text-[var(--accent-ink)]" dir="ltr">/admin</a> · <a href="{{ url('/tutor/login') }}" class="font-semibold text-[var(--accent-ink)]" dir="ltr">/tutor</a></p>
                </div>
            @endif
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[680px]" />
    </div>
</x-layouts.app>
