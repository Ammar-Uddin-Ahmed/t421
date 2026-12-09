<x-layouts.app>
    @php($pro = $tracks['pro'] ?? null)
    @php($quran = $tracks['quran'] ?? null)
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper')

    {{-- Hero --}}
    <div class="mx-auto max-w-[1200px] px-4 pb-16 pt-10 sm:px-8 md:pb-20">
        <div class="grid items-center gap-x-16 gap-y-12 lg:grid-cols-2">
            <div class="flex flex-col gap-6">
                <x-ui.chip tone="teal" icon="star" class="self-start">{{ __('Weekly live classes · Your own tutor') }}</x-ui.chip>
                <h1 class="text-[40px] font-semibold leading-[1.05] tracking-[-0.03em] sm:text-[52px] lg:text-[64px]">
                    {{ __('Speak it.') }}<br><span class="text-teal-x">{{ __('Understand it.') }}</span>
                </h1>
                @if (app()->getLocale() === 'ar')<p class="text-2xl font-semibold text-ink2"><span dir="ltr">Speak it. Understand it.</span></p>@else<p class="font-arabic text-2xl font-semibold text-ink2"><span dir="rtl">تكلّمها… وافهمها</span></p>@endif
                <p class="max-w-[540px] text-[19px] leading-[1.55] text-ink2">{{ __('Arabic for non-Arabic speakers, in two dedicated tracks: Arabic for the workplace, and Arabic for understanding the Quran. Learn at your pace, meet your tutor live every week, and chat with them any time.') }}</p>
                <div class="flex flex-wrap gap-3.5">
                    <x-ui.button variant="gold" size="lg" press href="#tracks" icon-end="chevron">{{ __('Choose your track') }}</x-ui.button>
                    @guest<x-ui.button size="lg" variant="quiet" :href="route('login')">{{ __('I already have an account') }}</x-ui.button>@endguest
                </div>
                <ul class="flex flex-wrap gap-x-6 gap-y-2.5 text-[13.5px] font-medium">
                    <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('Pay with mada, Visa, Mastercard or Apple Pay') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('VAT invoices included') }}</li>
                </ul>
            </div>

            {{-- Lattice panel (V3). The verse is the real ayah of the day from the imported Tanzil text; no verse and no word chips when
                 nothing is imported (there is no word-by-word source yet). Verse selection NEEDS SCHOLARLY REVIEW before release. --}}
            <x-ui.hero-panel gradient class="flex min-h-[320px] flex-col items-center justify-center gap-4 rounded-[32px] p-6 sm:p-10 lg:min-h-[440px]">
                <x-ui.skyline />
                @if ($verse)
                    <div class="glass-strong w-full rounded-3xl p-6 text-center text-ink">
                        <p class="text-[13px] font-medium text-ink2">{{ __('Verse of the day') }} · {{ $verse['surah_name'] ? $verse['surah_name'].' ' : '' }}<bdi>{{ $verse['surah'] }}:{{ $verse['ayah'] }}</bdi></p>
                        <p lang="ar" dir="rtl" class="font-quran mt-2 text-[28px] leading-[1.8] text-teal-x sm:text-[32px]">{{ $verse['text'] }}</p>
                        <p class="mt-2 text-[12.5px] text-ink2">{{ $verse['credit'] }}</p>
                    </div>
                @else
                    <x-logo-star variant="light" class="h-24 w-24" />
                    <p class="text-center text-xl font-semibold">{{ __('Speak it.') }} {{ __('Understand it.') }}</p>
                @endif
            </x-ui.hero-panel>
        </div>
    </div>

    {{-- Accents, from the dialects table --}}
    @if ($dialects->isNotEmpty())
        <section aria-labelledby="accents-heading" class="glass-bar border-y">
            <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-center gap-2.5 px-4 py-7 sm:px-8">
                <h2 id="accents-heading" class="me-2 text-xs font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Arabic accents') }}</h2>
                <ul class="flex flex-wrap justify-center gap-2.5">
                    @foreach ($dialects as $dialect)
                        <li><x-ui.chip tone="neutral" class="min-h-[36px] text-[14px]">{{ $dialect->tr('name') }}</x-ui.chip></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Tracks --}}
    <section id="tracks" class="mx-auto max-w-[1200px] scroll-mt-24 px-4 py-16 sm:px-8 md:py-[88px]">
        <div class="flex max-w-[620px] flex-col gap-2.5">
            <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-teal-x">{{ __('Our tracks') }}</p>
            <h2 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[44px]">{{ __('Two tracks. Two clear goals.') }}</h2>
            <p class="text-[19px] leading-[1.55] text-ink2">{{ __('Each track has its own curriculum, tutors and community, so you always learn exactly what you came for.') }}</p>
        </div>
        <div class="mt-10 grid gap-6 md:grid-cols-2">
            @foreach ([$pro, $quran] as $track)
                @continue(! $track)
                @php($isQuran = $track->isQuran())
                <a href="{{ route('tracks.show', $track) }}" @class(['group flex flex-col gap-3.5 rounded-[28px] border p-8 no-underline sm:p-9', $focus, 'border-[#C3E4D3] bg-em-t/85 backdrop-blur-[18px] shadow-[0_6px_0_var(--em-d)]' => $isQuran, 'glass-strong shadow-[0_6px_0_var(--line2)]' => ! $isQuran])>
                    <div class="flex items-center gap-3.5">
                        <x-logo-star :variant="$isQuran ? 'em' : 'teal'" class="h-12 w-12" />
                        <x-ui.chip :tone="$isQuran ? 'em' : 'teal'">{{ $track->tr('name') }}</x-ui.chip>
                    </div>
                    <h3 class="text-[30px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></h3>
                    <p class="text-lg font-medium text-ink">{{ $track->tr('tagline') }}</p>
                    <p class="text-[15px] leading-[1.6] text-ink2">{{ $track->tr('description') }}</p>
                    <ul class="space-y-1.5 text-sm text-ink">
                        @foreach ($track->publishedCourses->take(3) as $course)
                            <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-4 w-4 text-ok" />{{ $course->tr('title') }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-auto pt-2 text-[13.5px] text-ink2">{{ trans_choice(':count course|:count courses', $track->published_courses_count) }} · {{ __('from') }} <x-money :amount="$track->publishedCourses->min('price')" class="font-semibold text-ink" /></p>
                    <span class="inline-flex min-h-[44px] items-center gap-1.5 text-[15px] font-semibold text-teal-x">{{ __('Explore') }} <x-ui.icon name="chevron" class="h-4 w-4" /></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- How it works --}}
    <section class="mx-auto max-w-[1200px] px-4 pb-16 sm:px-8 md:pb-[88px]">
        <div class="flex max-w-[620px] flex-col gap-2.5">
            <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-teal-x">{{ __('How Lisan works') }}</p>
            <h2 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[44px]">{{ __('Learn, meet, ask.') }}</h2>
        </div>
        <ol class="mt-11 grid gap-7 md:grid-cols-3">
            @foreach ([
                ['book', 'teal', __('Learn at your pace'), __('Short video lessons, vocabulary and practice every week — on the web or in the app.')],
                ['video', 'ind', __('Meet live every week'), __('A live interactive class with your assigned tutor and a small cohort of fellow learners.')],
                ['chat', 'gold', __('Chat with your tutor'), __('Ask questions between classes in your cohort chat or privately with your tutor.')],
            ] as $i => [$icon, $tone, $heading, $text])
                <li class="flex flex-col gap-3.5 border-t-2 border-ink pt-5">
                    <div class="flex items-center justify-between"><span class="text-xs font-semibold uppercase tracking-[0.06em] text-ink tabular-nums">0{{ $i + 1 }}</span><x-ui.icon-tile :icon="$icon" :tone="$tone" /></div>
                    <h3 class="text-[22px] font-semibold leading-[1.25]">{{ $heading }}</h3>
                    <p class="text-[15px] leading-[1.6] text-ink2">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Audience --}}
    <section class="mx-auto max-w-[1200px] px-4 pb-16 sm:px-8 md:pb-[88px]">
        <ul class="grid gap-6 md:grid-cols-3">
            @foreach ([
                ['briefcase', 'teal', __('Working professionals'), __('Expats and teams in KSA and the GCC who need Arabic for meetings, clients and daily office life.')],
                ['group', 'gold', __('Children in Arabic institutes'), __('Story-based Quranic Arabic for ages 8–12, with progress updates for parents and institutes.')],
                ['language', 'ind', __('Learners worldwide'), __('Anyone, anywhere, who wants to finally understand Arabic — with a real tutor, not just an app.')],
            ] as [$icon, $tone, $heading, $text])
                <li><x-ui.card class="h-full p-6">
                    <x-ui.icon-tile :icon="$icon" :tone="$tone" />
                    <h3 class="mt-4 text-[17px] font-semibold leading-[1.3]">{{ $heading }}</h3>
                    <p class="mt-2 text-[13.5px] leading-[1.45] text-ink2">{{ $text }}</p>
                </x-ui.card></li>
            @endforeach
        </ul>
    </section>

    {{-- Schools and embassies: plain marketing copy, no figures --}}
    <section class="mx-auto max-w-[1200px] px-4 pb-16 sm:px-8 md:pb-[88px]">
        <x-ui.hero-panel tone="ink" class="rounded-[32px] p-8 sm:p-14">
            <div class="flex max-w-[640px] flex-col gap-[18px]">
                <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-[#8FD3DF]">{{ __('For schools and embassies') }}</p>
                <h2 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] text-white sm:text-[42px]">{{ __('Arabic for your whole team.') }}</h2>
                <p class="text-[19px] leading-[1.55] text-[#BCCDD3]">{{ __('Tell us about your staff, students or families and we will help set up cohorts with a tutor for your group.') }}</p>
                <div class="flex flex-wrap gap-3"><x-ui.button variant="gold" :href="'mailto:'.config('lisan.brand.support_email')">{{ __('Talk to us') }}</x-ui.button></div>
            </div>
        </x-ui.hero-panel>
    </section>

    {{-- Pricing: real course fees --}}
    @if ($pro || $quran)
        <section class="mx-auto max-w-[1200px] px-4 pb-16 sm:px-8 md:pb-[88px]">
            <div class="mb-9 flex flex-col items-center gap-2.5 text-center">
                <h2 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[44px]">{{ __('Transparent pricing.') }}</h2>
                <p class="max-w-[600px] text-[19px] leading-[1.55] text-ink2">{{ __('Each course has one fee, shown before you enroll. A VAT invoice is issued automatically.') }}</p>
            </div>
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ([$pro, $quran] as $track)
                    @continue(! $track || $track->publishedCourses->isEmpty())
                    @php($isQuran = $track->isQuran())
                    <div class="flex flex-col gap-4 glass rounded-3xl p-7">
                        <div class="flex items-center"><h3 class="text-[17px] font-semibold">{{ $track->tr('name') }}</h3><x-ui.chip :tone="$isQuran ? 'em' : 'teal'" class="ms-auto">{{ trans_choice(':count course|:count courses', $track->published_courses_count) }}</x-ui.chip></div>
                        <p class="text-[32px] font-semibold leading-[1.1] tabular-nums">{{ __('from') }} <x-money :amount="$track->publishedCourses->min('price')" /></p>
                        <hr class="border-line">
                        <ul class="flex flex-col gap-2.5 text-[13.5px]">
                            <li class="flex items-center gap-2.5"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('Weekly live class with your tutor') }}</li>
                            <li class="flex items-center gap-2.5"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('Direct chat with your tutor') }}</li>
                            <li class="flex items-center gap-2.5"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('VAT invoice issued automatically') }}</li>
                        </ul>
                        <x-ui.button :variant="$isQuran ? 'em' : 'primary'" press full class="mt-auto" :href="route('tracks.show', $track)">{{ __('Explore') }}</x-ui.button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- CTA --}}
    <section class="mx-auto max-w-[1200px] px-4 sm:px-8">
        <x-ui.hero-panel class="flex flex-col items-start justify-between gap-6 p-8 md:flex-row md:items-center md:p-12">
            <div>
                <h2 class="text-2xl font-semibold tracking-[-0.02em] md:text-3xl">{{ __('Your first live class could be this week.') }}</h2>
                <p class="mt-2 text-white/85">{{ __('Create an account, pick a track and reserve your seat in the next cohort.') }}</p>
            </div>
            <x-ui.button variant="gold" size="lg" press :href="route('register')" icon-end="chevron">{{ __('Get started') }}</x-ui.button>
        </x-ui.hero-panel>
    </section>
</x-layouts.app>
