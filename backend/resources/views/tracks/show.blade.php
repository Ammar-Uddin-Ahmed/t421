<x-layouts.app :title="$track->tr('name')">
    @php($isQuran = $track->isQuran())
    <div class="mx-auto max-w-[1200px] px-4 pt-6 sm:px-8">
    <x-ui.hero-panel :tone="$isQuran ? 'em' : 'teal'" class="rounded-[32px]">
        <div class="px-6 py-10 sm:px-12 sm:py-14">
            <div class="flex items-center gap-4">
                <x-logo-star variant="light" class="h-14 w-14" />
                <div>
                    <p class="text-lg font-medium text-white/85"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                    <h1 class="text-[32px] font-semibold leading-[1.1] tracking-[-0.03em] sm:text-[44px]">{{ $track->tr('name') }}</h1>
                </div>
            </div>
            <p class="mt-4 text-xl text-white">{{ $track->tr('tagline') }}</p>
            <p class="mt-2 max-w-2xl text-white/85">{{ $track->tr('description') }}</p>
            @if ($isQuran)
                <p class="quran-text mt-6 text-2xl text-gold-soft" dir="rtl">إِنَّا جَعَلْنَاهُ قُرْآنًا عَرَبِيًّا لَّعَلَّكُمْ تَعْقِلُونَ</p>
            @endif
        </div>
    </x-ui.hero-panel>
    </div>

    <section class="mx-auto max-w-[1200px] px-4 py-10 sm:px-8">
        @php($selectClasses = 'min-h-[44px] rounded-xl border-0 bg-card px-3 text-[14px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-[22px] font-semibold leading-[1.25]">{{ trans_choice(':count course|:count courses', $courses->count()) }}</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="level" aria-label="{{ __('All levels') }}" onchange="this.form.submit()" class="{{ $selectClasses }}">
                    <option value="">{{ __('All levels') }}</option>
                    @foreach (\App\Enums\CourseLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected(request('level') === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </select>
                <select name="audience" aria-label="{{ __('All audiences') }}" onchange="this.form.submit()" class="{{ $selectClasses }}">
                    <option value="">{{ __('All audiences') }}</option>
                    <option value="adults" @selected(request('audience') === 'adults')>{{ __('Adults') }}</option>
                    <option value="kids" @selected(request('audience') === 'kids')>{{ __('Kids') }}</option>
                    <option value="all" @selected(request('audience') === 'all')>{{ __('Everyone') }}</option>
                </select>
            </form>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($courses as $course)
                <x-course-card :course="$course" />
            @empty
                <x-ui.card class="col-span-full p-10 text-center text-ink2">{{ __('No courses match these filters yet.') }}</x-ui.card>
            @endforelse
        </div>

        <x-ui.soft-card class="mt-12 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="font-semibold">{{ $isQuran ? __('Looking for Arabic for work instead?') : __('Want to understand the Quran too?') }}</p>
                <p class="text-[13.5px] text-ink2">{{ __('Our two tracks are completely separate, so you can follow both at your own pace.') }}</p>
            </div>
            <x-ui.button :variant="$isQuran ? 'primary' : 'em'" :href="route('tracks.show', $isQuran ? 'professionals' : 'quran')">{{ $isQuran ? __('Explore Lisan Pro') : __('Explore Lisan Quran') }}</x-ui.button>
        </x-ui.soft-card>
    </section>
</x-layouts.app>
