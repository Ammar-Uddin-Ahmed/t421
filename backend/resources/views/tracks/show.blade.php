<x-layouts.app :title="$track->tr('name')">
    @php($isQuran = $track->isQuran())
    <section @class(['text-white', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-pro-700' => ! $isQuran])>
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
            <div class="flex items-center gap-4">
                <x-logo-mark :variant="$isQuran ? 'quran' : 'pro'" class="h-14 w-14 rounded-xl ring-2 ring-white/30" />
                <div>
                    <p class="text-lg font-semibold text-white/80"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                    <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $track->tr('name') }}</h1>
                </div>
            </div>
            <p class="mt-4 text-xl text-white/90">{{ $track->tr('tagline') }}</p>
            <p class="mt-2 max-w-2xl text-white/75">{{ $track->tr('description') }}</p>
            @if ($isQuran)
                <p class="quran-text mt-6 text-2xl text-gold-soft" dir="rtl">إِنَّا جَعَلْنَاهُ قُرْآنًا عَرَبِيًّا لَّعَلَّكُمْ تَعْقِلُونَ</p>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-bold">{{ trans_choice(':count course|:count courses', $courses->count()) }}</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="level" onchange="this.form.submit()" class="input w-auto py-2">
                    <option value="">{{ __('All levels') }}</option>
                    @foreach (\App\Enums\CourseLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected(request('level') === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </select>
                <select name="audience" onchange="this.form.submit()" class="input w-auto py-2">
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
                <div class="card col-span-full p-10 text-center text-muted">{{ __('No courses match these filters yet.') }}</div>
            @endforelse
        </div>

        <div class="mt-12 card flex flex-col items-start justify-between gap-4 p-6 md:flex-row md:items-center">
            <div>
                <p class="font-bold">{{ $isQuran ? __('Looking for Arabic for work instead?') : __('Want to understand the Quran too?') }}</p>
                <p class="text-sm text-muted">{{ __('Our two tracks are completely separate, so you can follow both at your own pace.') }}</p>
            </div>
            <a href="{{ route('tracks.show', $isQuran ? 'professionals' : 'quran') }}" class="btn {{ $isQuran ? 'btn-pro' : 'btn-quran' }}">{{ $isQuran ? __('Explore Lisan Pro') : __('Explore Lisan Quran') }}</a>
        </div>
    </section>
</x-layouts.app>
