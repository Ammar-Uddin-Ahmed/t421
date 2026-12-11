<x-layouts.app :title="__('Course catalogue')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $field = 'min-h-[48px] rounded-full border-0 bg-card px-5 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] '.$focus;
    @endphp
    {{-- F-097: course search, the website version of the app's Courses screen. Lists only this site's courses (F-104). --}}
    <section class="mx-auto max-w-[1240px] px-4 pb-24 pt-12 sm:px-8">
        <x-site.heading :eyebrow="__('Courses')" :title="__('Course catalogue')" :highlight="__('All courses in this app')" />

        <form method="GET" action="{{ route('courses.index') }}" role="search" class="card-lift mt-8 flex flex-col gap-3 rounded-[24px] p-3 sm:flex-row sm:items-center sm:rounded-full sm:p-2">
            <label for="course-search" class="sr-only">{{ __('Search courses') }}</label>
            <input id="course-search" type="search" name="q" value="{{ $term }}" maxlength="100" placeholder="{{ __('Search courses') }}" class="flex-1 {{ $field }}">
            <label for="course-level" class="sr-only">{{ __('All levels') }}</label>
            <select id="course-level" name="level" class="{{ $field }}">
                <option value="">{{ __('All levels') }}</option>
                @foreach (\App\Enums\CourseLevel::cases() as $option)
                    <option value="{{ $option->value }}" @selected($level === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-gold min-h-[48px] cursor-pointer rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Search') }}</button>
        </form>

        <p class="mt-6 text-[14.5px] text-ink2" role="status" data-testid="course-count">{{ trans_choice(':count course|:count courses', $courses->count()) }}</p>
        <div class="mt-4 grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-testid="course-results">
            @forelse ($courses as $course)
                <x-course-card :course="$course" />
            @empty
                <p class="text-ink2">{{ __('No courses match your search.') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.app>
