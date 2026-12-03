<x-layouts.teacher :title="__('Classes')">
    <div class="mx-auto max-w-[1200px] px-4 py-8 sm:px-8">
        <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Teacher view') }}</p>
        <h1 class="mt-1.5 text-[32px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Classes') }}</h1>

        @if ($cohorts->isEmpty())
            <x-ui.card class="mt-6 p-8 text-center">
                <x-ui.icon name="group" class="mx-auto h-8 w-8 text-ink2" />
                <p class="mt-3 text-[15px] text-ink2">{{ __('You have no classes yet.') }}</p>
            </x-ui.card>
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cohorts as $cohort)
                    <li>
                        <a href="{{ route('teach.cohort', $cohort) }}" class="block min-h-[44px] rounded-[20px] border border-line bg-card p-5 no-underline hover:border-line2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
                            <p class="text-[17px] font-semibold leading-[1.3]">{{ app()->getLocale() === 'ar' ? $cohort->course->title_ar : $cohort->course->title_en }}</p>
                            <p class="mt-1 text-[13.5px] text-ink2">{{ $cohort->name }}</p>
                            <p class="mt-3 text-[13.5px] text-ink2">{{ $cohort->scheduleLabel() }}</p>
                            <p class="mt-1 text-[13.5px] font-medium">{{ trans_choice(':count learner|:count learners', $cohort->active_enrollments_count, ['count' => $cohort->active_enrollments_count]) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.teacher>
