@php
    $panel = request()->is('admin', 'admin/*') ? 'admin' : (request()->is('tutor', 'tutor/*') ? 'tutor' : null);
    $user = auth()->user();
@endphp
<x-layouts.app :title="__('Access denied')">
    <div class="mx-auto flex max-w-md flex-col px-4 py-16 text-center">
        <x-logo-star class="mx-auto h-12 w-12" />

        @if ($panel && $user)
            <h1 class="mt-4 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">
                {{ $panel === 'admin' ? __('The admin panel is for administrators only') : __('The tutor portal is for tutors only') }}
            </h1>
            <p class="mt-3 text-[15px] text-ink2">
                {{ __('You are signed in as') }} <bdi class="font-semibold text-ink">{{ $user->email }}</bdi>,
                {{ __('which does not have access to this area.') }}
            </p>

            <x-ui.card class="mt-8 space-y-3 p-6">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <input type="hidden" name="panel" value="{{ $panel }}">
                    <x-ui.button type="submit" press full>{{ __('Sign out and switch account') }}</x-ui.button>
                </form>
                <x-ui.button variant="quiet" full :href="route('dashboard')">{{ __('Back to my learning') }}</x-ui.button>
            </x-ui.card>
        @else
            <h1 class="mt-4 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Access denied') }}</h1>
            <p class="mt-3 text-[15px] text-ink2">{{ __('You do not have permission to view this page.') }}</p>
            <x-ui.button class="mx-auto mt-8" press :href="route('home')">{{ __('Back to home') }}</x-ui.button>
        @endif
    </div>
</x-layouts.app>
