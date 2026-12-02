<x-layouts.app>
    @php($pro = $tracks['pro'] ?? null)
    @php($quran = $tracks['quran'] ?? null)

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-brand-900 text-white">
        <div class="star-pattern absolute inset-0"></div>
        <div class="absolute -end-24 -top-24 h-96 w-96 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="absolute -bottom-32 -start-24 h-80 w-80 rounded-full bg-brand-600/30 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-2">
            <div>
                <span class="pill bg-white/10 text-mist"><x-lisan-icon name="sparkle" class="h-3.5 w-3.5" />{{ __('Weekly live classes · Your own tutor') }}</span>
                <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                    {{ __('Speak it.') }}<br><span class="uline text-mist">{{ __('Understand it.') }}</span>
                </h1>
                @if (app()->getLocale() === 'ar')<p class="mt-3 text-2xl font-semibold text-mist/90" dir="ltr">Speak it. Understand it.</p>@else<p class="mt-3 font-arabic text-2xl font-semibold text-mist/90" dir="rtl">تكلّمها… وافهمها</p>@endif
                <p class="mt-6 max-w-xl text-lg text-white/80">{{ __('Arabic for non-Arabic speakers, in two dedicated tracks: Arabic for the workplace, and Arabic for understanding the Quran. Learn at your pace, meet your tutor live every week, and chat with them any time.') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#tracks" class="btn btn-white btn-lg">{{ __('Choose your track') }} <x-lisan-icon name="arrow" class="h-4 w-4" /></a>
                    @guest<a href="{{ route('login') }}" class="btn btn-white-outline btn-lg">{{ __('I already have an account') }}</a>@endguest
                </div>
                <div class="mt-10 flex flex-wrap items-center gap-6 text-sm text-white/70">
                    <span class="flex items-center gap-2"><x-lisan-icon name="shield" class="h-5 w-5 text-mist" />{{ __('Pay with mada, Visa, Mastercard or Apple Pay') }}</span>
                    <span class="flex items-center gap-2"><x-lisan-icon name="receipt" class="h-5 w-5 text-mist" />{{ __('VAT invoices included') }}</span>
                </div>
            </div>

            {{-- Product glimpse --}}
            <div class="relative hidden space-y-4 lg:block">
                <div class="card p-5 text-ink shadow-2xl">
                    <div class="flex items-center justify-between">
                        <span class="pill bg-success/10 text-success"><span class="h-2 w-2 animate-pulse rounded-full bg-success"></span>{{ __('Live now') }}</span>
                        <span class="text-xs text-muted">{{ __('Week 4 · Business Arabic') }}</span>
                    </div>
                    <p class="mt-3 text-lg font-bold">{{ __('Meetings: agreeing & disagreeing politely') }}</p>
                    <div class="mt-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-pro-600 text-sm font-bold text-white">OH</span>
                        <div><p class="text-sm font-semibold">Omar Al-Harbi</p><p class="text-xs text-muted">{{ __('Your tutor') }}</p></div>
                        <span class="btn btn-pro ms-auto min-h-9">{{ __('Join class') }}</span>
                    </div>
                </div>
                <div class="card p-5 text-ink shadow-2xl">
                    <p class="quran-text text-center text-2xl text-quran-ink" dir="rtl">إِنَّا أَنزَلْنَاهُ قُرْآنًا عَرَبِيًّا لَّعَلَّكُمْ تَعْقِلُونَ</p>
                    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-lg bg-quran-50 p-2"><p class="font-arabic font-bold text-quran-ink">أَنزَلْنَا</p><p class="text-muted">{{ __('We sent down') }}</p></div>
                        <div class="rounded-lg bg-quran-50 p-2"><p class="font-arabic font-bold text-quran-ink">قُرْآنًا</p><p class="text-muted">{{ __('a recitation') }}</p></div>
                        <div class="rounded-lg bg-quran-50 p-2"><p class="font-arabic font-bold text-quran-ink">تَعْقِلُونَ</p><p class="text-muted">{{ __('you understand') }}</p></div>
                    </div>
                </div>
                <div class="card flex w-72 items-center gap-4 p-4 text-ink shadow-2xl">
                    <div class="min-w-0 flex-1"><p class="text-xs text-muted">{{ __('Your progress') }}</p><p class="text-lg font-extrabold">68%</p></div>
                    <div class="relative h-14 w-14 rounded-full" style="background: conic-gradient(var(--c-brand-700) 68%, var(--c-surface-2) 0)"><span class="absolute inset-1.5 flex items-center justify-center rounded-full bg-surface text-xs font-extrabold">68%</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Tracks --}}
    <section id="tracks" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-16 sm:px-6">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-extrabold tracking-tight">{{ __('Two tracks. Two clear goals.') }}</h2>
            <p class="mt-3 text-muted">{{ __('Each track has its own curriculum, tutors and community, so you always learn exactly what you came for.') }}</p>
        </div>
        <div class="mt-10 grid gap-6 md:grid-cols-2">
            @foreach ([$pro, $quran] as $track)
                @continue(! $track)
                @php($isQuran = $track->isQuran())
                <a href="{{ route('tracks.show', $track) }}" @class(['group relative overflow-hidden rounded-hero p-8 text-white transition hover:-translate-y-1 hover:shadow-xl', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-pro-700' => ! $isQuran])>
                    <div class="absolute -end-10 -top-10 h-48 w-48 rounded-full bg-white/10"></div>
                    <x-logo-mark :variant="$isQuran ? 'quran' : 'pro'" class="relative h-12 w-12 rounded-xl ring-2 ring-white/30" />
                    <p class="relative mt-6 text-xl font-semibold text-white/80"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                    <h3 class="relative text-3xl font-extrabold">{{ $track->tr('name') }}</h3>
                    <p class="relative mt-1 text-lg text-white/90">{{ $track->tr('tagline') }}</p>
                    <p class="relative mt-4 max-w-md text-sm text-white/75">{{ $track->tr('description') }}</p>
                    <ul class="relative mt-6 space-y-1.5 text-sm">
                        @foreach ($track->publishedCourses->take(3) as $course)
                            <li class="flex items-center gap-2"><x-lisan-icon name="check" class="h-4 w-4 text-white/80" />{{ $course->tr('title') }}</li>
                        @endforeach
                    </ul>
                    <div class="relative mt-8 flex items-center justify-between">
                        <span class="text-sm text-white/80">{{ trans_choice(':count course|:count courses', $track->published_courses_count) }} · {{ __('from') }} <x-money :amount="$track->publishedCourses->min('price')" class="font-bold text-white" /></span>
                        <span class="btn btn-white">{{ __('Explore') }} <x-lisan-icon name="arrow" class="h-4 w-4" /></span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-y border-sand-200 bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
            <h2 class="text-center text-3xl font-extrabold tracking-tight">{{ __('How Lisan works') }}</h2>
            <div class="mt-12 grid gap-8 md:grid-cols-3">
                @foreach ([
                    ['book', __('Learn at your pace'), __('Short video lessons, vocabulary and practice every week — on the web or in the app.')],
                    ['video', __('Meet live every week'), __('A live interactive class with your assigned tutor and a small cohort of fellow learners.')],
                    ['chat', __('Chat with your tutor'), __('Ask questions between classes in your cohort chat or privately with your tutor.')],
                ] as $i => [$icon, $heading, $text])
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-100 text-link"><x-lisan-icon :name="$icon" class="h-7 w-7" /></div>
                        <p class="mt-2 text-xs font-bold text-brand-500">0{{ $i + 1 }}</p>
                        <h3 class="mt-1 text-lg font-bold">{{ $heading }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Audience --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ([
                ['briefcase', __('Working professionals'), __('Expats and teams in KSA and the GCC who need Arabic for meetings, clients and daily office life.')],
                ['users', __('Children in Arabic institutes'), __('Story-based Quranic Arabic for ages 8–12, with progress updates for parents and institutes.')],
                ['globe', __('Learners worldwide'), __('Anyone, anywhere, who wants to finally understand Arabic — with a real tutor, not just an app.')],
            ] as [$icon, $heading, $text])
                <div class="card p-6">
                    <x-lisan-icon :name="$icon" class="h-6 w-6 text-link" />
                    <h3 class="mt-4 font-bold">{{ $heading }}</h3>
                    <p class="mt-2 text-sm text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- CTA --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="flex flex-col items-start justify-between gap-6 rounded-hero bg-brand-700 p-8 text-white md:flex-row md:items-center md:p-12">
            <div>
                <h2 class="text-2xl font-extrabold md:text-3xl">{{ __('Your first live class could be this week.') }}</h2>
                <p class="mt-2 text-white/80">{{ __('Create a free account, pick a track and reserve your seat in the next cohort.') }}</p>
            </div>
            <a href="{{ route('register') }}" class="btn btn-white btn-lg">{{ __('Get started') }} <x-lisan-icon name="arrow" class="h-4 w-4" /></a>
        </div>
    </section>
</x-layouts.app>
