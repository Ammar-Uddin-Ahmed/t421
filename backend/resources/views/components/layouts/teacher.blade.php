@props(['title' => null])
{{-- Signed-in tutor shell: the global header/footer from layouts.app, plus the flat v2 ink sidebar (teacher portal: no press base).
     Only real pages: Classes (/teach), the tutor panel and Log out. Props: title. The slot is the page content. --}}
@php
    $teacherItems = [
        ['label' => __('Classes'), 'href' => route('teach.index'), 'icon' => 'grid', 'active' => request()->routeIs('teach.*')],
        ['label' => __('Tutor panel'), 'href' => url('/tutor'), 'icon' => 'dashboard', 'active' => false],
    ];
@endphp
<x-layouts.app :title="$title">
    <div class="flex flex-col lg:flex-row lg:items-stretch">
        <div class="flex w-full flex-col bg-ink-surface lg:min-h-[calc(100vh-4rem)] lg:w-60 lg:flex-none">
            <x-ui.sidebar :items="$teacherItems" :label="__('Teacher navigation')" class="!pb-1 lg:!w-full">
                <span class="inline-flex items-center gap-2.5 text-[18px] font-semibold"><x-logo-star class="h-8 w-8" />Lisan</span>
            </x-ui.sidebar>
            <form method="POST" action="{{ route('logout') }}" class="px-4 pb-6">@csrf
                <button class="flex min-h-[44px] w-full items-center gap-3 rounded-xl px-3 text-start text-[14.5px] font-medium text-white/70 hover:bg-white/5 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-ink-surface">
                    <x-ui.icon name="logout" class="h-5 w-5 rtl:-scale-x-100" />{{ __('Log out') }}
                </button>
            </form>
        </div>
        <div class="min-w-0 flex-1">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
