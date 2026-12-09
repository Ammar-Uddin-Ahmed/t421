<x-layouts.app>
    @php($pro = $tracks['pro'] ?? null)
    @php($quran = $tracks['quran'] ?? null)
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper')

    {{-- Hero (redesign v2). The right-hand card is a fixed example phrase (an everyday greeting), not religious text and
         not a score: voice scoring is not built yet, so the card has no microphone and no feedback bubble. --}}
    <div class="mx-auto max-w-[1200px] px-4 pb-16 pt-10 sm:px-8 md:pb-20">
        <div class="grid items-center gap-x-16 gap-y-12 lg:grid-cols-2">
            <div class="flex flex-col gap-[26px]">
                @if ($dialects->isNotEmpty())
                    <x-ui.chip tone="teal" class="self-start">{{ __('Arabic in the accent you need') }}</x-ui.chip>
                @endif
                <h1 class="text-[40px] font-semibold leading-[1.05] tracking-[-0.03em] sm:text-[52px] lg:text-[64px]">
                    {{ __('Speak Arabic the way people') }} <span class="text-teal-x">{{ __('really speak it.') }}</span>
                </h1>
                <p class="max-w-[540px] text-[19px] leading-[1.55] text-ink2">{{ __('Two dedicated tracks: Arabic for the workplace, and Arabic for understanding the Quran. Learn phrases in the accent you choose, at your own pace, with a tutor and a small group.') }}</p>
                <div class="flex flex-wrap gap-3.5">
                    <x-ui.button variant="gold" size="lg" press href="#tracks" icon-end="chevron">{{ __('Choose your track') }}</x-ui.button>
                    @guest<x-ui.button size="lg" variant="quiet" :href="route('login')">{{ __('I already have an account') }}</x-ui.button>@endguest
                </div>
                <ul class="flex flex-wrap gap-x-[22px] gap-y-2.5 text-[13.5px] font-medium">
                    <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('Pay with mada, Visa, Mastercard or Apple Pay') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('VAT invoices included') }}</li>
                    <li class="flex items-center gap-2"><x-ui.icon name="check" class="h-5 w-5 text-ok" />{{ __('Works in Arabic and English') }}</li>
                </ul>
            </div>

            <x-ui.hero-panel class="flex min-h-[360px] flex-col justify-center gap-4 rounded-[32px] px-6 py-10 sm:px-9 lg:min-h-[480px]">
                <div class="rounded-3xl bg-card p-7 text-ink">
                    <div class="flex items-center gap-3">
                        <x-ui.chip tone="teal">{{ $dialects->first()?->tr('name') ?? __('Arabic') }}</x-ui.chip>
                        <span class="ms-auto text-[13.5px] text-ink2">{{ __('Example phrase') }}</span>
                    </div>
                    <p lang="ar" dir="rtl" class="mt-4 text-center text-[40px] font-semibold leading-[1.35] sm:text-[48px]">كيف حالك؟</p>
                    <p class="mt-1 text-center text-[17px] italic text-ink2" dir="ltr">kayf haalak?</p>
                    <p class="mt-1 text-center text-[17px] font-semibold">{{ __('How are you?') }}</p>
                </div>
                <div class="ms-14 flex items-center gap-3 rounded-[20px] bg-card px-[18px] py-3.5 text-ink">
                    <x-ui.icon-tile icon="language" tone="ind" />
                    <p class="text-[13.5px]"><b class="font-semibold">{{ __('Same phrase, other accents.') }}</b><br><span class="text-ink2">{{ __('Switch the accent on any phrase in a lesson.') }}</span></p>
                </div>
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
                <a href="{{ route('tracks.show', $track) }}" @class(['group flex flex-col gap-3.5 rounded-[28px] border p-8 no-underline sm:p-9', $focus, 'border-[#C3E4D3] bg-em-t' => $isQuran, 'border-line bg-card' => ! $isQuran])>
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
                    <div class="flex flex-col gap-4 rounded-3xl border border-line bg-card p-7">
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

</x-layouts.app>
