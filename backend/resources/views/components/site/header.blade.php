@php
    $profile = app(\App\Services\AppProfile::class);
    $site = $profile->key();
    $isRtl = in_array(app()->getLocale(), config('lisan.rtl_locales'), true);
    $siteName = match ($site) { 'pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran'), default => 'Lisan' };
    $siteLine = match ($site) { 'pro' => __('Arabic for the workplace'), 'quran' => __('Understand the Quran you recite'), default => __('Arabic for work and for the Quran') };
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    $user = auth()->user();
    $links = [];
    if ($site === 'pro') {
        $links[] = ['label' => __('Courses'), 'href' => route('tracks.show', 'professionals'), 'active' => request()->is('tracks/*', 'courses/*')];
        $links[] = ['label' => __('How it works'), 'href' => route('home').'#how', 'active' => false];
        $links[] = ['label' => __('For teams'), 'href' => route('home').'#teams', 'active' => false];
    } elseif ($site === 'quran') {
        $links[] = ['label' => __('Courses'), 'href' => route('tracks.show', 'quran'), 'active' => request()->is('tracks/*', 'courses/*')];
        $links[] = ['label' => __('Learning path'), 'href' => route('home').'#path', 'active' => false];
        $links[] = ['label' => __('For families'), 'href' => route('home').'#families', 'active' => false];
    } else {
        $links[] = ['label' => __('Lisan Pro'), 'href' => route('tracks.show', 'professionals'), 'active' => request()->is('tracks/professionals')];
        $links[] = ['label' => __('Lisan Quran'), 'href' => route('tracks.show', 'quran'), 'active' => request()->is('tracks/quran')];
    }
    if ($user && $user->isParent()) {
        $links[] = ['label' => __('Parent portal'), 'href' => route('parent.home'), 'active' => request()->routeIs('parent.*')];
        $links[] = ['label' => __('Missions'), 'href' => route('missions'), 'active' => request()->routeIs('missions')];   // F-114 family missions
    } elseif ($user && $user->isScholar()) {
        $links[] = ['label' => __('Scholar portal'), 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')];
    } elseif ($user && ! $user->isAdmin() && ! $user->isTutor()) {
        $links[] = ['label' => __('My learning'), 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard', 'learn.*')];
        $links[] = ['label' => __('Leaderboard'), 'href' => route('leaderboard'), 'active' => request()->routeIs('leaderboard')];
        if (! $user->isMinor() || app(\App\Services\Features::class)->enabled('chat_for_minors')) {
            $links[] = ['label' => __('Messages'), 'href' => route('chat'), 'active' => request()->routeIs('chat')];
        }
        if (! $user->isMinor() && app(\App\Services\Features::class)->enabled('expert_booking')) {
            $links[] = ['label' => __('Experts'), 'href' => route('experts.index'), 'active' => request()->routeIs('experts.*', 'expert-bookings.*')];
        }
        // F-016, F-036: speech practice (voice_scoring). The Quran site recites; the Pro site practises phrases.
        if (app(\App\Services\Features::class)->enabled('voice_scoring')) {
            $links[] = app(\App\Services\AppProfile::class)->key() === 'quran'
                ? ['label' => __('Recite'), 'href' => route('voice.recite'), 'active' => request()->routeIs('voice.recite')]
                : ['label' => __('Pronounce'), 'href' => route('voice.pronounce'), 'active' => request()->routeIs('voice.pronounce')];
        }
    }
@endphp
{{-- Site header (design v5): a thin accent strip with the site line, language and account links, then the sticky main bar. --}}
<div class="bg-[var(--accent)] text-white">
    <div class="mx-auto flex min-h-[40px] max-w-[1240px] items-center gap-4 px-4 text-[13px] sm:px-8">
        <span class="hidden truncate opacity-90 sm:inline">{{ $siteLine }}</span>
        <div class="ms-auto flex items-center gap-1">
            {{-- F-043: a link to each other interface language, in its own script. --}}
            @foreach (array_diff(['en', 'ar', 'ur'], [app()->getLocale()]) as $otherLocale)
                <a href="{{ route('locale', $otherLocale) }}" hreflang="{{ $otherLocale }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 font-medium text-white no-underline hover:bg-white/10 {{ $focus }}">
                    @if ($loop->first)<x-ui.icon name="language" class="h-4 w-4" />@endif<span lang="{{ $otherLocale }}">{{ ['en' => 'English', 'ar' => 'العربية', 'ur' => 'اردو'][$otherLocale] }}</span>
                </a>
            @endforeach
            @guest
                <a href="{{ route('login') }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 font-medium text-white no-underline hover:bg-white/10 {{ $focus }}"><x-ui.icon name="user" class="h-4 w-4" />{{ __('Log in') }}</a>
            @endguest
        </div>
    </div>
</div>
<header class="sticky top-0 z-40 border-b border-line bg-paper/95 text-ink backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex min-h-[78px] max-w-[1240px] items-center gap-x-8 gap-y-2 px-4 sm:px-8">
        <a href="{{ route('home') }}" class="inline-flex min-h-[48px] items-center gap-3 text-ink no-underline {{ $focus }} rounded-xl">
            <x-logo-star :variant="$site === 'quran' ? 'em' : 'teal'" class="h-10 w-10" />
            <span class="flex flex-col leading-tight">
                <span class="text-[19px] font-semibold tracking-[-0.02em]">{{ $siteName }}</span>
                <span lang="ar" class="font-arabic text-[13px] font-medium text-gold-d">{{ match ($site) { 'pro' => 'لسان المهني', 'quran' => 'لسان القرآن', default => 'لسان' } }}</span>
            </span>
        </a>

        <nav aria-label="{{ __('Main') }}" class="hidden items-center gap-x-1 lg:flex">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                   @class(['inline-flex min-h-[44px] items-center rounded-full px-4 text-[15px] no-underline', $focus, 'bg-[var(--accent-t)] font-semibold text-[var(--accent-ink)]' => $link['active'], 'font-medium text-ink hover:bg-sunk' => ! $link['active']])>{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="ms-auto flex items-center gap-2">
            @auth
                @if (! $user->isAdmin() && ! $user->isTutor() && ! $user->isParent() && ! $user->isScholar())
                    @php($headerStats = app(\App\Services\GamificationService::class)->summary($user))
                    {{-- a11y: the chips are visual; screen readers get the full sentence (accessible name matches what it says). --}}
                    <a href="{{ route('leaderboard') }}" class="hidden items-center gap-2 rounded-full no-underline sm:flex {{ $focus }}">
                        <span class="sr-only">{{ __(':count-day streak', ['count' => $headerStats['current_streak']]) }}, {{ __(':count points', ['count' => number_format($headerStats['points'])]) }}</span>
                        <span aria-hidden="true" class="flex items-center gap-2">
                            <x-ui.stat-chip kind="streak" :value="$headerStats['current_streak']" />
                            <x-ui.stat-chip kind="points" :value="number_format($headerStats['points'])" />
                        </span>
                    </a>
                @endif
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                    <button type="button" @click="menu = !menu" x-bind:aria-expanded="menu" aria-haspopup="true" class="inline-flex h-12 w-12 items-center justify-center rounded-full {{ $focus }}">
                        <span class="sr-only">{{ $user->name }}</span>
                        <span aria-hidden="true"><x-ui.avatar :initials="$user->initials()" /></span>
                    </button>
                    <div x-cloak x-show="menu" x-transition class="absolute end-0 mt-2 w-64 rounded-[20px] border border-line bg-card p-1.5 text-ink shadow-xl">
                        <div class="px-3 py-2">
                            <p class="text-sm font-semibold">{{ $user->name }}</p>
                            <p class="truncate text-[13px] text-ink2" dir="ltr">{{ $user->email }}</p>
                        </div>
                        @if ($user->isParent())
                            <a href="{{ route('parent.home') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('Parent portal') }}</a>
                        @elseif ($user->isScholar())
                            <a href="{{ route('dashboard') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('Scholar portal') }}</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('My learning') }}</a>
                            <a href="{{ route('account') }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm no-underline hover:bg-sunk {{ $focus }}">{{ __('Account & invoices') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="flex min-h-[44px] w-full items-center rounded-xl px-3 text-start text-sm font-medium text-bad hover:bg-sunk {{ $focus }}">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('register') }}" class="btn-gold hidden min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold no-underline sm:inline-flex {{ $focus }}">{{ __('Get started') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>
            @endauth
            <button type="button" class="inline-flex h-12 w-12 items-center justify-center rounded-xl text-ink lg:hidden {{ $focus }}" @click="open = !open" x-bind:aria-expanded="open" aria-controls="mobile-menu" aria-label="{{ __('Menu') }}"><x-ui.icon name="menu" class="h-6 w-6" /></button>
        </div>
    </div>
    <nav id="mobile-menu" x-cloak x-show="open" aria-label="{{ __('Main') }}" class="border-t border-line bg-paper px-4 py-2 lg:hidden">
        @foreach ($links as $link)
            <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif class="flex min-h-[48px] items-center rounded-xl px-3 text-[15px] no-underline {{ $focus }} {{ $link['active'] ? 'font-semibold text-[var(--accent-ink)]' : 'font-medium text-ink' }}">{{ $link['label'] }}</a>
        @endforeach
        @guest
            <a href="{{ route('register') }}" class="flex min-h-[48px] items-center rounded-xl px-3 text-[15px] font-semibold text-ink no-underline {{ $focus }}">{{ __('Get started') }}</a>
        @endguest
    </nav>
</header>
