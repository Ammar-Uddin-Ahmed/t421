<x-layouts.app :title="__('Lisan Pro')">
    @php($courses = $siteCourses ?? $track?->publishedCourses ?? collect())
    {{-- Lisan Pro home (design v5). Dark hero band with the bronze headline, floating stats, courses, a vertical
         "how it works" list, accents, a teams panel, FAQ and a closing band. Only real figures; the example phrase is an
         everyday office sentence, not lesson data. --}}
    <section class="relative overflow-hidden bg-ink-surface text-white">
        {{-- Wide screens (xl): three columns, as in Option F. The glowing medallion in its own column at the start edge, the
             headline in the middle, the example phrase inside the dome arch at the end. Smaller screens keep two columns with the
             medallion cropped at the end edge behind the card. --}}
        <x-star-pattern class="xl:[&_.art-medallion]:hidden" />
        <div class="relative mx-auto grid max-w-[1240px] items-center gap-12 px-4 pb-32 pt-16 sm:px-8 lg:grid-cols-12 lg:pb-40 lg:pt-24 xl:max-w-[1440px] xl:grid-cols-[minmax(180px,1fr)_minmax(0,600px)_300px] xl:gap-x-24 xl:pe-28">
            <div class="relative hidden self-stretch xl:block" aria-hidden="true">
                <span class="art-medallion-solo absolute end-0 top-1/2 aspect-square h-[min(820px,135%)] -translate-y-1/2"></span>
            </div>
            <div class="flex flex-col gap-6 lg:col-span-7 xl:col-span-1">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Lisan Pro') }}</p>
                <h1 class="text-[42px] font-semibold leading-[1.05] tracking-[-0.03em] sm:text-[56px] lg:text-[68px] xl:text-[62px]">{{ __('Arabic that works') }}<br><span class="text-gold">{{ __('at work.') }}</span></h1>
                <p class="max-w-[560px] text-[18px] leading-[1.65] text-white/80">{{ __('Business Arabic for meetings, clients and daily office life. Short lessons at your pace, a weekly live class with your tutor, and the accent of the city you work in.') }}</p>
                <div class="flex flex-wrap gap-3">
                    <a href="#courses" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('See the courses') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
                    @guest<a href="{{ route('login') }}" class="inline-flex min-h-[56px] items-center rounded-full px-7 text-[16px] font-semibold text-white no-underline shadow-[inset_0_0_0_1.5px_rgb(255_255_255/0.35)] hover:bg-white/10">{{ __('I already have an account') }}</a>@endguest
                </div>
            </div>
            <div class="lg:col-span-5 xl:col-span-1 xl:self-end">
                <div class="relative mx-auto max-w-[420px] xl:max-w-[300px] xl:pt-[240px]">
                    <span class="dome-frame pointer-events-none absolute -inset-x-[112px] top-0 -bottom-40 hidden xl:block" aria-hidden="true"></span>
                    <div class="relative rounded-[28px] bg-card p-7 pb-14 text-ink shadow-2xl xl:p-5 xl:pb-5">
                        <div class="flex flex-wrap items-center gap-2"><x-ui.chip tone="teal">{{ $dialects->first()?->tr('name') ?? __('Arabic') }}</x-ui.chip><span class="ms-auto whitespace-nowrap text-[12.5px] text-ink2">{{ __('Example phrase') }}</span></div>
                        <p lang="ar" dir="rtl" class="mt-5 text-center font-arabic text-[34px] font-semibold leading-[1.4] xl:text-[24px]">هل يمكننا تحديد موعد؟</p>
                        <p class="mt-1 text-center text-[15px] italic text-ink2" dir="ltr">hal yumkinuna tahdid maw'id?</p>
                        <p class="mt-1 text-center text-[16px] font-semibold">{{ __('Can we set an appointment?') }}</p>
                    </div>
                    <div class="absolute -bottom-8 -start-6 hidden rounded-2xl bg-card px-5 py-3 text-ink shadow-xl sm:flex sm:items-center sm:gap-3 xl:relative xl:inset-auto xl:mx-auto xl:mt-4 xl:w-fit">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="briefcase" class="h-5 w-5" /></span>
                        <span class="text-[13.5px]"><b class="block font-semibold">{{ __('Built for the office') }}</b><span class="text-ink2">{{ __('Meetings, email, small talk') }}</span></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="relative mx-auto -mt-16 max-w-[1240px] px-4 sm:px-8">
        <x-site.stat-strip :stats="[
            ['book', trans_choice(':count course|:count courses', $courses->count()), __('Business Arabic')],
            ['language', trans_choice(':count accent|:count accents', $dialects->count()), __('Choose yours')],
            ['video', __('Weekly'), __('Live class with your tutor')],
            ['receipt', __('VAT invoice'), __('Issued automatically')],
        ]" />
    </div>

    <section id="courses" class="mx-auto max-w-[1240px] scroll-mt-28 px-4 pt-24 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <x-site.heading :eyebrow="__('Courses')" :title="__('Pick the course that')" :highlight="__('fits your job.')" />
            @if ($track)<a href="{{ route('tracks.show', $track) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold no-underline">{{ __('All courses') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>@endif
        </div>
        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($courses->take(6) as $course)
                <x-course-card :course="$course" />
            @empty
                <p class="text-ink2">{{ __('New courses are coming soon.') }}</p>
            @endforelse
        </div>
    </section>

    <section id="how" class="mx-auto mt-28 max-w-[1240px] scroll-mt-28 px-4 sm:px-8">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="lg:sticky lg:top-32">
                    <x-site.heading :eyebrow="__('How it works')" :title="__('Learn, meet,')" :highlight="__('use it on Monday.')" :lead="__('Every week has three parts. Together they take about two to three hours.')" />
                </div>
            </div>
            <ol class="flex flex-col gap-5 lg:col-span-7">
                @foreach ([
                    ['play', __('Learn at your pace'), __('Short video lessons, vocabulary and practice every week — on the web or in the app.')],
                    ['video', __('Meet live every week'), __('A live interactive class with your assigned tutor and a small cohort of fellow learners.')],
                    ['chat', __('Chat with your tutor'), __('Ask questions between classes in your cohort chat or privately with your tutor.')],
                    ['star', __('Check your progress'), __('Quizzes after lessons, points and a streak that forgives a missed day.')],
                ] as $i => [$icon, $title, $text])
                    <li class="card-lift flex gap-5 rounded-[24px] p-6">
                        <span class="text-[40px] font-semibold leading-none text-gold-d tabular-nums">0{{ $i + 1 }}</span>
                        <div class="flex-1">
                            <div class="flex items-center gap-3"><x-ui.icon :name="$icon" class="h-5 w-5 text-[var(--accent-ink)]" /><h3 class="text-[19px] font-semibold">{{ $title }}</h3></div>
                            <p class="mt-2 text-[15px] leading-relaxed text-ink2">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @if ($dialects->isNotEmpty())
        <section class="wash-accent mt-28 py-16">
            <div class="mx-auto max-w-[1240px] px-4 text-center sm:px-8">
                <x-site.heading center :eyebrow="__('Accents')" :title="__('Learn the Arabic')" :highlight="__('your colleagues speak.')" />
                <ul class="mt-8 flex flex-wrap justify-center gap-3">
                    @foreach ($dialects as $dialect)
                        <li class="rounded-full border border-line bg-card px-5 py-2.5 text-[15px] font-medium">{{ $dialect->tr('name') }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section id="teams" class="mx-auto mt-28 max-w-[1240px] scroll-mt-28 px-4 sm:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-2">
            <div class="mx-auto flex w-full max-w-[420px] flex-col items-center gap-4 text-center">
                <x-site.arch-art tone="ink" class="w-full">
                    <x-ui.icon name="building" class="seal-icon" />
                    <p class="seal-title">{{ __('Your team, one cohort') }}</p>
                    <span class="seal-rule" aria-hidden="true"></span>
                </x-site.arch-art>
                <p class="max-w-[300px] text-[14.5px] text-ink2">{{ __('A tutor and a schedule that fit your office hours.') }}</p>
            </div>
            <div class="flex flex-col gap-6">
                <x-site.heading :eyebrow="__('For teams')" :title="__('Arabic for your')" :highlight="__('whole team.')" :lead="__('Tell us about your staff and we will help set up cohorts with a tutor for your group.')" />
                <ul class="flex flex-col gap-3 text-[15px]">
                    @foreach ([__('A private cohort for your company'), __('One VAT invoice for the whole team'), __('Progress you can follow')] as $line)
                        <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-ok-t text-ok"><x-ui.icon name="check" class="h-4 w-4" /></span>{{ $line }}</li>
                    @endforeach
                </ul>
                <div><a href="mailto:{{ config('lisan.brand.support_email') }}" class="btn-gold inline-flex min-h-[52px] items-center rounded-full px-7 text-[15px] font-semibold no-underline">{{ __('Talk to us') }}</a></div>
            </div>
        </div>
    </section>

    <section class="mx-auto mt-28 max-w-[900px] px-4 sm:px-8">
        <x-site.heading center :eyebrow="__('Questions')" :title="__('Good to')" :highlight="__('know.')" />
        <x-site.faq class="mt-10" :items="[
            [__('How do I pay?'), __('With mada, Visa, Mastercard or Apple Pay. Each course has one fee, shown before you enroll.')],
            [__('Do I get an invoice?'), __('Yes. A VAT invoice is issued automatically and stays in your account.')],
            [__('Which accent will I learn?'), __('You pick an accent and can switch it on any phrase in a lesson.')],
            [__('What happens each week?'), __('You study the week\'s lessons at your pace, join one live class with your tutor and can message your tutor any time.')],
        ]" />
    </section>

    <section class="mx-auto mt-24 max-w-[1240px] px-4 sm:px-8">
        <div class="wash-gold frame-gold flex flex-col items-start justify-between gap-6 rounded-[32px] p-10 md:flex-row md:items-center md:p-14">
            <div>
                <h2 class="text-[28px] font-semibold tracking-[-0.02em] md:text-[34px]">{{ __('Your first live class could be') }} <span class="riwaq-hl">{{ __('this week.') }}</span></h2>
                <p class="mt-2 text-[16px] text-ink2">{{ __('Create an account, pick a course and reserve your seat in the next cohort.') }}</p>
            </div>
            <a href="{{ route('register') }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Get started') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
        </div>
    </section>
</x-layouts.app>
