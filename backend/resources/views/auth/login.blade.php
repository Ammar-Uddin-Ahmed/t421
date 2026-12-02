<x-layouts.app :title="__('Log in')">
    <div class="mx-auto grid max-w-6xl lg:grid-cols-2 lg:gap-12 lg:px-6 lg:py-10">
    <x-auth-panel />
    <div class="mx-auto flex w-full max-w-md flex-col justify-center px-4 py-16">
        <div class="text-center">
            <x-logo-mark class="mx-auto h-12 w-12" />
            <h1 class="mt-4 text-2xl font-extrabold">{{ __('Welcome back') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Log in to continue learning.') }}</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="card mt-8 space-y-4 p-6">
            @csrf
            <div>
                <label class="label" for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" autocomplete="email">
                @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" required class="input" autocomplete="current-password">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-sand-300 text-link"> {{ __('Remember me') }}</label>
            <button class="btn btn-primary w-full">{{ __('Log in') }}</button>
            <p class="text-center text-sm text-muted">{{ __('New to Lisan?') }} <a href="{{ route('register') }}" class="font-semibold text-link">{{ __('Create an account') }}</a></p>
        </form>

        @if (app()->environment('local'))
            <div class="mt-6 rounded-card border border-dashed border-sand-300 p-4 text-xs text-muted">
                <p class="font-semibold text-ink">{{ __('Demo student accounts') }} <span class="font-normal">(password: <code>password</code>)</span></p>
                <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2">
                    <li>student@lisan.test</li><li>imran@lisan.test</li><li>amina@lisan.test</li><li>david@lisan.test</li>
                </ul>
                <p class="mt-3">{{ __('Staff sign in at') }} <a href="{{ url('/admin/login') }}" class="font-semibold text-link" dir="ltr">/admin</a> · <a href="{{ url('/tutor/login') }}" class="font-semibold text-link" dir="ltr">/tutor</a></p>
            </div>
        @endif
    </div>
    </div>
</x-layouts.app>
