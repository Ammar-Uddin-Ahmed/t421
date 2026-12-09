<x-layouts.app :title="__('Lisan Quran')">
    @php($courses = $track?->publishedCourses ?? collect())
    {{-- Lisan Quran home (design v5). Calm, centred hero with an emerald arch, floating stats, a numbered learning path,
         courses, a families section (parent account, consent, progress), FAQ and a closing band.
         No Quran text is typed on this page: verses may only come from the imported Tanzil data. --}}
    <section class="relative overflow-hidden">
        <div class="mx-auto max-w-[1240px] px-4 pt-16 text-center sm:px-8 lg:pt-20">
            <p class="ornament mx-auto text-[13px] font-semibold uppercase tracking-[0.14em]">{{ __('Lisan Quran') }}</p>
            <h1 class="mx-auto mt-5 max-w-[900px] text-[42px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[58px] lg:text-[68px]">{{ __('Understand the Quran') }} <span class="riwaq-hl">{{ __('you recite.') }}</span></h1>
            <p class="mx-auto mt-6 max-w-[640px] text-[18px] leading-[1.7] text-ink2">{{ $track?->tr('description') ?? __('Quranic vocabulary, the fundamentals of grammar and morphology, and guided comprehension, with a qualified tutor.') }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="#courses" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Start learning') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
                @feature('parent_registration')<a href="{{ route('register.parent') }}" class="btn-outline inline-flex min-h-[56px] items-center gap-2 rounded-full px-7 text-[16px] font-semibold no-underline"><x-ui.icon name="group" class="h-5 w-5" />{{ __('For parents') }}</a>@endfeature
            </div>
        </div>

        <div class="relative mx-auto mt-16 max-w-[1240px] px-4 sm:px-8">
            <div class="grid items-end gap-6 md:grid-cols-3">
                <div class="card-lift hidden flex-col gap-2 rounded-[24px] p-6 text-start md:flex md:mb-16">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-em-t text-em-x"><x-ui.icon name="book" class="h-5 w-5" /></span>
                    <p class="text-[17px] font-semibold">{{ __('Vocabulary first') }}</p>
                    <p class="text-[14px] text-ink2">{{ __('Learn the words that appear most often, so recitation starts to make sense.') }}</p>
                </div>
                <x-site.arch-art class="mx-auto aspect-[3/4] w-full max-w-[380px]">
                    <div class="flex h-full flex-col items-center justify-center gap-4 p-10 text-center">
                        <x-logo-star variant="light" class="h-16 w-16" />
                        <p lang="ar" class="font-arabic text-[34px] font-semibold">لسان القرآن</p>
                        <span class="h-px w-16 bg-gold" aria-hidden="true"></span>
                        <p class="text-[15px] text-white/85">{{ __('Read · Understand · Grow') }}</p>
                    </div>
                </x-site.arch-art>
                <div class="card-lift hidden flex-col gap-2 rounded-[24px] p-6 text-start md:flex md:mb-16">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="shield-check" class="h-5 w-5" /></span>
                    <p class="text-[17px] font-semibold">{{ __('Safe for children') }}</p>
                    <p class="text-[14px] text-ink2">{{ __('Children learn under a parent account. Nothing is shared without consent.') }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="relative mx-auto mt-12 max-w-[1240px] px-4 sm:px-8">
        <x-site.stat-strip :stats="[
            ['book', trans_choice(':count course|:count courses', $courses->count()), __('From beginner to intermediate')],
            ['group', __('Kids and adults'), __('Courses for each')],
            ['video', __('Weekly'), __('Live class with your tutor')],
            ['shield-check', __('Parent controls'), __('Consent and progress')],
        ]" />
    </div>

    <section id="path" class="mx-auto mt-28 max-w-[1240px] scroll-mt-28 px-4 sm:px-8">
        <x-site.heading center :eyebrow="__('Learning path')" :title="__('One clear path,')" :highlight="__('one step at a time.')" />
        <x-site.steps class="mt-14" :steps="[
            ['book', __('Choose a course'), __('Pick the level that fits you or your child.')],
            ['group', __('Join a cohort'), __('Learn with a tutor and a small group.')],
            ['play', __('Study each week'), __('Short lessons and vocabulary at your own pace.')],
            ['star', __('Practise and check'), __('Quizzes after lessons show what stuck.')],
            ['chart', __('See your progress'), __('Points, streaks and a record parents can follow.')],
        ]" />
    </section>

    <section id="courses" class="wash-accent mt-28 scroll-mt-28 py-20">
        <div class="mx-auto max-w-[1240px] px-4 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <x-site.heading :eyebrow="__('Courses')" :title="__('Courses for')" :highlight="__('every age.')" />
                @if ($track)<a href="{{ route('tracks.show', $track) }}" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-6 text-[15px] font-semibold no-underline">{{ __('All courses') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>@endif
            </div>
            <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($courses->take(6) as $course)
                    <x-course-card :course="$course" />
                @empty
                    <p class="text-ink2">{{ __('New courses are coming soon.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="families" class="mx-auto mt-28 max-w-[1240px] scroll-mt-28 px-4 sm:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-12">
            <div class="flex flex-col gap-6 lg:col-span-6">
                <x-site.heading :eyebrow="__('For families')" :title="__('You stay in charge')" :highlight="__('of your child\'s learning.')" :lead="__('Create a parent account, add your child with a nickname and an age range, and give consent once you have confirmed your email.')" />
                @feature('parent_registration')<div><a href="{{ route('register.parent') }}" class="btn-gold inline-flex min-h-[52px] items-center gap-2 rounded-full px-7 text-[15px] font-semibold no-underline">{{ __('Create a parent account') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a></div>@endfeature
            </div>
            <ul class="grid gap-4 sm:grid-cols-2 lg:col-span-6">
                @foreach ([
                    ['user', __('Only a nickname'), __('No date of birth, no photo. Just a nickname and an age range.')],
                    ['shield-check', __('Your consent'), __('Given by you, recorded with a date, and withdrawable at any time.')],
                    ['chart', __('Clear progress'), __('Follow your child\'s progress in the parent portal.')],
                    ['trophy', __('No public ranking'), __('Children never appear on the leaderboard.')],
                ] as [$icon, $title, $text])
                    <li class="card-lift rounded-[24px] p-6">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-em-t text-em-x"><x-ui.icon :name="$icon" class="h-5 w-5" /></span>
                        <p class="mt-4 text-[17px] font-semibold">{{ $title }}</p>
                        <p class="mt-1.5 text-[14px] leading-relaxed text-ink2">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="mx-auto mt-28 max-w-[900px] px-4 sm:px-8">
        <x-site.heading center :eyebrow="__('Questions')" :title="__('Good to')" :highlight="__('know.')" />
        <x-site.faq class="mt-10" :items="[
            [__('Can my child use Lisan Quran?'), __('Yes, through a parent account. You add the child, confirm your email and give consent.')],
            [__('Where does the Quran text come from?'), __('From the Tanzil Project (tanzil.net), copied verbatim and never edited.')],
            [__('How do I pay?'), __('With mada, Visa, Mastercard or Apple Pay. Each course has one fee, shown before you enroll.')],
            [__('What happens each week?'), __('You study the week\'s lessons at your pace, join one live class with your tutor and can message your tutor any time.')],
        ]" />
    </section>

    <section class="mx-auto mt-24 max-w-[1240px] px-4 sm:px-8">
        <x-ui.hero-panel tone="em" class="flex flex-col items-start justify-between gap-6 rounded-[32px] p-10 md:flex-row md:items-center md:p-14">
            <div>
                <h2 class="text-[28px] font-semibold tracking-[-0.02em] md:text-[34px]">{{ __('Begin your journey with the Quran\'s language.') }}</h2>
                <p class="mt-2 text-[16px] text-white/85">{{ __('Create an account, pick a course and reserve your seat in the next cohort.') }}</p>
            </div>
            <a href="{{ route('register') }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Get started') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
        </x-ui.hero-panel>
    </section>
</x-layouts.app>
