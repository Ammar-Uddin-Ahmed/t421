<x-layouts.app :title="__('Log in')">
    <div class="mx-auto grid max-w-[1200px] gap-12 px-4 py-10 sm:px-8 lg:grid-cols-2">
        <x-auth-panel />
        <div class="mx-auto flex w-full max-w-md flex-col justify-center py-6">
            <div class="text-center">
                <x-logo-star class="mx-auto h-12 w-12" />
                <h1 class="mt-4 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Welcome back') }}</h1>
                <p class="mt-1 text-[15px] text-ink2">{{ __('Log in to continue learning.') }}</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="mt-8">
                @csrf
                <x-ui.card class="space-y-4 p-6">
                    <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autofocus autocomplete="email" />
                    <x-ui.text-field name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-[15px]"><input type="checkbox" name="remember" class="h-5 w-5 rounded accent-[var(--teal)]"> {{ __('Remember me') }}</label>
                    <x-ui.button type="submit" size="lg" press full>{{ __('Log in') }}</x-ui.button>
                    <p class="text-center text-[14px] text-ink2">{{ __('New to Lisan?') }} <a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center font-semibold text-teal-x underline-offset-4 hover:underline">{{ __('Create an account') }}</a></p>
                </x-ui.card>
            </form>

            @if (app()->environment('local'))
                <div class="mt-6 rounded-2xl border border-dashed border-line2 p-4 text-[13px] text-ink2">
                    <p class="font-semibold text-ink">{{ __('Demo student accounts') }} <span class="font-normal">(password: <code>password</code>)</span></p>
                    <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2" dir="ltr">
                        <li>student@lisan.test</li><li>imran@lisan.test</li><li>amina@lisan.test</li><li>david@lisan.test</li>
                    </ul>
                    <p class="mt-3">{{ __('Staff sign in at') }} <a href="{{ url('/admin/login') }}" class="font-semibold text-teal-x" dir="ltr">/admin</a> · <a href="{{ url('/tutor/login') }}" class="font-semibold text-teal-x" dir="ltr">/tutor</a></p>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
