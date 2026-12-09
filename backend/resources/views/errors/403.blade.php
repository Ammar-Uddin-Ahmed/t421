@php
    $panel = request()->is('admin', 'admin/*') ? 'admin' : (request()->is('tutor', 'tutor/*') ? 'tutor' : null);
    $user = auth()->user();
@endphp
<x-layouts.app :title="__('Access denied')">
    <x-site.error-shell code="403" :eyebrow="__('Access denied')">
        @if ($panel && $user)
            <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[40px]">
                {{ $panel === 'admin' ? __('The admin panel is for administrators only') : __('The tutor portal is for tutors only') }}
            </h1>
            <p class="max-w-[520px] text-[16px] leading-relaxed text-ink2">
                {{ __('You are signed in as') }} <bdi class="font-semibold text-ink">{{ $user->email }}</bdi>,
                {{ __('which does not have access to this area.') }}
            </p>

            <div class="mt-4 flex flex-wrap justify-center gap-3 md:justify-start">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <input type="hidden" name="panel" value="{{ $panel }}">
                    <button type="submit" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-7 text-[16px] font-semibold"><x-ui.icon name="logout" class="h-5 w-5 rtl:-scale-x-100" />{{ __('Sign out and switch account') }}</button>
                </form>
                <a href="{{ route('dashboard') }}" class="btn-outline inline-flex min-h-[56px] items-center rounded-full px-7 text-[16px] font-semibold no-underline">{{ __('Back to my learning') }}</a>
            </div>
        @else
            <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[40px]">{{ __('Access denied') }}</h1>
            <p class="max-w-[520px] text-[16px] leading-relaxed text-ink2">{{ __('You do not have permission to view this page.') }}</p>
            <a href="{{ route('home') }}" class="btn-gold mt-4 inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Back to home') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
        @endif
    </x-site.error-shell>
</x-layouts.app>
