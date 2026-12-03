<x-layouts.teacher :title="__('Classes')">
    @php
        $courseTitle = app()->getLocale() === 'ar' ? $cohort->course->title_ar : $cohort->course->title_en;
        $statusTones = ['on_track' => 'ok', 'slowing' => 'gold', 'needs_nudge' => 'bad'];
        $statusLabels = ['on_track' => __('On track'), 'slowing' => __('Slowing'), 'needs_nudge' => __('Needs a nudge')];
        $nudge = array_values(array_filter($report['rows'], fn ($row) => $row['status'] === 'needs_nudge'));
    @endphp
    <div class="mx-auto flex max-w-[1200px] flex-col gap-6 px-4 py-8 sm:px-8">
        <div class="flex flex-wrap items-end gap-4">
            <div class="min-w-0 flex-1 basis-80">
                <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2">{{ __('Teacher view') }}</p>
                <h1 class="mt-1.5 text-[32px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ $courseTitle }} · {{ $cohort->name }}</h1>
                <p class="mt-1 text-[13.5px] text-ink2">{{ trans_choice(':count learner|:count learners', $report['learners'], ['count' => $report['learners']]) }} · {{ $cohort->scheduleLabel() }}</p>
            </div>
            @if ($cohorts->count() > 1)
                <x-ui.chip :href="route('teach.index')" tone="neutral">{{ __('All classes') }}</x-ui.chip>
            @endif
        </div>

        <div class="grid gap-4" style="grid-template-columns:repeat(auto-fit,minmax(min(200px,100%),1fr))">
            <x-ui.kpi-card :label="__('Learners enrolled')" :value="$report['learners']" />
            <x-ui.card>
                <div class="text-[12px] font-semibold uppercase leading-snug tracking-[0.06em] text-ink2">{{ __('Active this week') }}</div>
                <div class="mt-2 text-[32px] font-semibold leading-[1.1] tracking-[-0.02em] tabular-nums">{{ $report['active_this_week'] }} <span class="text-[13.5px] font-normal text-ink2">{{ __('of :count', ['count' => $report['learners']]) }}</span></div>
                <x-ui.meter class="mt-3" :value="$report['active_this_week']" :max="max(1, $report['learners'])" :label="__('Active this week')" />
            </x-ui.card>
            <x-ui.card>
                <div class="text-[12px] font-semibold uppercase leading-snug tracking-[0.06em] text-ink2">{{ __('Average progress') }}</div>
                <div class="mt-2 text-[32px] font-semibold leading-[1.1] tracking-[-0.02em] tabular-nums">{{ $report['average_progress'] }}%</div>
                <x-ui.meter class="mt-3" :value="$report['average_progress']" :label="__('Average progress')" />
            </x-ui.card>
            <div class="rounded-[20px] border border-bad/25 bg-bad-t p-5 text-bad">
                <div class="text-[12px] font-semibold uppercase leading-snug tracking-[0.06em]">{{ __('Needs a nudge') }}</div>
                <div class="mt-2 text-[32px] font-semibold leading-[1.1] tabular-nums">{{ $report['needs_nudge'] }}</div>
                <p class="mt-1.5 text-[13.5px] text-ink">{{ __('No activity for :days days', ['days' => \App\Services\CohortProgressReport::NUDGE_AFTER_DAYS]) }}</p>
                @if ($nudge)
                    <ul class="mt-2 flex flex-wrap gap-x-3 text-[13.5px] font-medium text-ink">
                        @foreach ($nudge as $row)<li dir="auto">{{ $row['name'] }}</li>@endforeach
                    </ul>
                @endif
            </div>
        </div>

        <x-ui.card class="!rounded-3xl !px-2.5 !pb-1 !pt-1.5">
            <h2 class="px-3 pb-1.5 pt-3.5 text-[18px] font-semibold">{{ __('Learner progress') }}</h2>
            @if ($report['rows'] === [])
                <div class="p-8 text-center text-[14px] text-ink2">
                    <x-ui.icon name="group" class="mx-auto h-8 w-8" />
                    <p class="mt-3">{{ __('No learners are enrolled in this class yet.') }}</p>
                </div>
            @else
                <x-ui.data-table :caption="__('Learner progress')" :columns="[__('Learner'), __('Lessons done'), __('Progress'), __('Points'), __('Last activity'), __('Status')]">
                    @foreach ($report['rows'] as $row)
                        <tr>
                            <td class="border-b border-line p-3 align-middle"><div class="flex items-center gap-2.5"><x-ui.avatar :initials="$row['initials']" size="s" /><b dir="auto" class="font-medium">{{ $row['name'] }}</b></div></td>
                            <td class="border-b border-line p-3 align-middle tabular-nums">{{ $row['lessons_done'] }}</td>
                            <td class="min-w-[150px] border-b border-line p-3 align-middle"><div class="flex items-center gap-2.5"><x-ui.meter class="flex-1" :value="$row['progress']" :label="__('Progress')" /><span class="w-10 text-[13.5px] tabular-nums">{{ $row['progress'] }}%</span></div></td>
                            <td class="border-b border-line p-3 align-middle font-semibold tabular-nums">{{ number_format($row['points']) }}</td>
                            <td class="whitespace-nowrap border-b border-line p-3 align-middle text-ink2">{{ $row['last_activity']?->locale(app()->getLocale())->diffForHumans() ?? __('No activity yet') }}</td>
                            <td class="border-b border-line p-3 align-middle"><x-ui.chip :tone="$statusTones[$row['status']]">{{ $statusLabels[$row['status']] }}</x-ui.chip></td>
                        </tr>
                    @endforeach
                </x-ui.data-table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.teacher>
