@php
    $panel = request()->is('admin', 'admin/*') ? 'admin' : (request()->is('tutor', 'tutor/*') ? 'tutor' : null);
    $user = auth()->user();
@endphp
<x-layouts.app :title="__('Access denied')">
    <div class="mx-auto flex max-w-md flex-col px-4 py-16 text-center">
        <x-logo-mark class="mx-auto h-12 w-12" />

        @if ($panel && $user)
            <h1 class="mt-4 text-2xl font-extrabold">
                {{ $panel === 'admin' ? __('The admin panel is for administrators only') : __('The tutor portal is for tutors only') }}
            </h1>
            <p class="mt-3 text-sm text-muted">
                {{ __('You are signed in as') }} <bdi class="font-semibold text-ink">{{ $user->email }}</bdi>,
                {{ __('which does not have access to this area.') }}
            </p>

            <div class="card mt-8 space-y-3 p-6">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <input type="hidden" name="panel" value="{{ $panel }}">
                    <button class="btn btn-primary w-full">{{ __('Sign out and switch account') }}</button>
                </form>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary w-full">{{ __('Back to my learning') }}</a>
            </div>
        @else
            <h1 class="mt-4 text-2xl font-extrabold">{{ __('Access denied') }}</h1>
            <p class="mt-3 text-sm text-muted">{{ __('You do not have permission to view this page.') }}</p>
            <a href="{{ route('home') }}" class="btn btn-primary mx-auto mt-8">{{ __('Back to home') }}</a>
        @endif
    </div>
</x-layouts.app>
