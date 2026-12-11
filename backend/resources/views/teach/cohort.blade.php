<x-layouts.teacher :title="__('Classes')">
    @php
        $courseTitle = app()->getLocale() === 'ar' ? $cohort->course->title_ar : $cohort->course->title_en;
        $statusTones = ['on_track' => 'ok', 'slowing' => 'gold', 'needs_nudge' => 'bad'];
        $statusLabels = ['on_track' => __('On track'), 'slowing' => __('Slowing'), 'needs_nudge' => __('Needs a nudge')];
        $nudge = array_values(array_filter($report['rows'], fn ($row) => $row['status'] === 'needs_nudge'));
        $kpiLabel = 'text-[12px] font-semibold uppercase leading-snug tracking-[0.08em] text-ink2';
        $kpiValue = 'mt-2 text-[34px] font-semibold leading-[1.1] tracking-[-0.02em] tabular-nums';
    @endphp
    {{-- Tutor cohort report (design v5): a dark band with the class title, a floating four-part figure strip overlapping it,
         then the learner table. Read-only: no export or nudge actions. --}}
    <section class="relative overflow-hidden bg-[var(--accent)] text-white">
        <x-star-pattern />
        <div class="relative mx-auto flex max-w-[1200px] flex-wrap items-end gap-4 px-4 pb-28 pt-10 sm:px-8">
            <div class="min-w-0 flex-1 basis-80">
                <p class="ornament ornament-start text-[12.5px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Teacher view') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[40px]">{{ $courseTitle }} <span class="text-gold">· {{ $cohort->name }}</span></h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[14px] text-white/75">
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="group" class="h-4 w-4 text-gold" />{{ trans_choice(':count learner|:count learners', $report['learners'], ['count' => $report['learners']]) }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-4 w-4 text-gold" />{{ $cohort->scheduleLabel() }}</span>
                </p>
            </div>
            @if ($cohorts->count() > 1)
                <a href="{{ route('teach.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full px-5 text-[14px] font-semibold text-white no-underline shadow-[inset_0_0_0_1.5px_rgb(255_255_255/0.35)] hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="grid" class="h-4 w-4" />{{ __('All classes') }}</a>
            @endif
        </div>
    </section>

    <div class="relative mx-auto -mt-16 flex max-w-[1200px] flex-col gap-8 px-4 pb-16 sm:px-8">
        <div class="card-lift relative z-10 grid gap-y-6 rounded-[28px] p-6 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div>
                <div class="{{ $kpiLabel }}">{{ __('Learners enrolled') }}</div>
                <div class="{{ $kpiValue }}">{{ $report['learners'] }}</div>
            </div>
            <div class="lg:border-s lg:border-line lg:ps-8">
                <div class="{{ $kpiLabel }}">{{ __('Active this week') }}</div>
                <div class="{{ $kpiValue }}">{{ $report['active_this_week'] }} <span class="text-[13.5px] font-normal text-ink2">{{ __('of :count', ['count' => $report['learners']]) }}</span></div>
                <x-ui.meter class="mt-3" :value="$report['active_this_week']" :max="max(1, $report['learners'])" :label="__('Active this week')" />
            </div>
            <div class="lg:border-s lg:border-line lg:ps-8">
                <div class="{{ $kpiLabel }}">{{ __('Average progress') }}</div>
                <div class="{{ $kpiValue }}">{{ $report['average_progress'] }}%</div>
                <x-ui.meter class="mt-3" :value="$report['average_progress']" tone="gold" :label="__('Average progress')" />
            </div>
            <div class="rounded-2xl bg-bad-t p-4 text-bad lg:ms-4">
                <div class="text-[12px] font-semibold uppercase leading-snug tracking-[0.08em]">{{ __('Needs a nudge') }}</div>
                <div class="mt-1 text-[34px] font-semibold leading-[1.1] tabular-nums">{{ $report['needs_nudge'] }}</div>
                <p class="mt-1 text-[13px] text-ink">{{ __('No activity for :days days', ['days' => \App\Services\CohortProgressReport::NUDGE_AFTER_DAYS]) }}</p>
                @if ($nudge)
                    <ul class="mt-2 flex flex-wrap gap-x-3 text-[13.5px] font-medium text-ink">
                        @foreach ($nudge as $row)<li dir="auto">{{ $row['name'] }}</li>@endforeach
                    </ul>
                @endif
            </div>
        </div>

        <section class="card-lift rounded-[28px] px-3 pb-2 pt-2">
            <h2 class="flex items-center gap-3 px-4 pb-2 pt-4 text-[20px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="chart" class="h-5 w-5" /></span>{{ __('Learner progress') }}</h2>
            @if ($report['rows'] === [])
                <div class="p-10 text-center text-[14px] text-ink2">
                    <span class="arch-sm frame-gold mx-auto grid h-24 w-20 place-items-center bg-gold-t text-gold-x"><x-ui.icon name="group" class="h-8 w-8" /></span>
                    <p class="mt-4">{{ __('No learners are enrolled in this class yet.') }}</p>
                </div>
            @else
                <x-ui.data-table :caption="__('Learner progress')" :columns="[__('Learner'), __('Lessons done'), __('Progress'), __('Points'), __('Last activity'), __('Status')]">
                    @foreach ($report['rows'] as $row)
                        <tr class="hover:bg-paper">
                            <td class="border-b border-line p-3 align-middle"><div class="flex items-center gap-2.5"><x-ui.avatar :initials="$row['initials']" size="m" /><b dir="auto" class="font-semibold">{{ $row['name'] }}</b></div></td>
                            <td class="border-b border-line p-3 align-middle tabular-nums">{{ $row['lessons_done'] }}</td>
                            <td class="min-w-[160px] border-b border-line p-3 align-middle"><div class="flex items-center gap-2.5"><x-ui.meter class="flex-1" :value="$row['progress']" :label="__('Progress')" /><span class="w-10 text-[13.5px] tabular-nums">{{ $row['progress'] }}%</span></div></td>
                            <td class="border-b border-line p-3 align-middle font-semibold tabular-nums">{{ number_format($row['points']) }}</td>
                            <td class="whitespace-nowrap border-b border-line p-3 align-middle text-ink2">{{ $row['last_activity']?->locale(app()->getLocale())->diffForHumans() ?? __('No activity yet') }}</td>
                            <td class="border-b border-line p-3 align-middle"><x-ui.chip :tone="$statusTones[$row['status']]">{{ $statusLabels[$row['status']] }}</x-ui.chip></td>
                        </tr>
                    @endforeach
                </x-ui.data-table>
            @endif
        </section>

        {{-- F-115 class analytics (no learner names), F-111 the teacher's ratings, F-114 missions for this class. --}}
        <section class="card-lift rounded-[28px] p-6" aria-labelledby="class-analytics-title" data-testid="class-analytics">
            <h2 id="class-analytics-title" class="text-[20px] font-semibold">{{ __('Class analytics (last :days days)', ['days' => \App\Services\LearningAnalytics::DEFAULT_DAYS]) }}</h2>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div><dt class="{{ $kpiLabel }}">{{ __('Learning time (est.)') }}</dt><dd class="mt-1 text-[22px] font-semibold">{{ __(':n min', ['n' => $analytics['learning_minutes']]) }}</dd></div>
                <div><dt class="{{ $kpiLabel }}">{{ __('Lessons completed') }}</dt><dd class="mt-1 text-[22px] font-semibold">{{ $analytics['lessons_completed'] }}</dd></div>
                <div><dt class="{{ $kpiLabel }}">{{ __('Quiz average') }}</dt><dd class="mt-1 text-[22px] font-semibold">{{ $analytics['quiz_average'] === null ? '—' : $analytics['quiz_average'].'%' }}</dd></div>
                <div><dt class="{{ $kpiLabel }}">{{ __('Live class attendance') }}</dt><dd class="mt-1 text-[22px] font-semibold">{{ $analytics['attendance']['rate'] === null ? '—' : $analytics['attendance']['rate'].'%' }}</dd></div>
            </dl>
            <h3 class="mt-5 text-[16px] font-semibold">{{ __('Hardest lessons for this class') }}</h3>
            <ul class="mt-2 list-disc ps-5 text-[14.5px]" data-testid="hardest-lessons">
                @forelse ($analytics['hardest_lessons'] as $h)<li>{{ $h['lesson'] }}: {{ $h['average_percent'] }}% ({{ trans_choice(':count attempt|:count attempts', $h['attempts']) }})</li>@empty<li class="list-none text-ink2">—</li>@endforelse
            </ul>
            <p class="mt-5 text-[14.5px]" data-testid="teacher-rating">{{ $ratings['average'] === null ? __('No ratings yet.') : __('Your rating: :avg of 5 from :count ratings', ['avg' => $ratings['average'], 'count' => $ratings['count']]) }} <a href="{{ route('ratings') }}" class="underline">{{ __('Details') }}</a></p>
        </section>

        <section aria-labelledby="missions-title" class="grid gap-4">
            <h2 id="missions-title" class="text-[20px] font-semibold">{{ __('Missions') }}</h2>
            @if (session('status'))<p class="rounded-2xl bg-card p-3 text-[14px] shadow" role="status">{{ session('status') }}</p>@endif
            @if ($errors->any())<p class="rounded-2xl bg-bad-t p-3 text-[14px] text-bad" role="alert">{{ $errors->first() }}</p>@endif
            <ul class="grid gap-3 md:grid-cols-2">
                @foreach ($missions as $m)<x-analytics.mission :m="$m" />@endforeach
            </ul>
            <x-analytics.mission-form :action="route('teach.missions.store', $cohort)" :title="__('Set a mission for this class')" :learners="$learners" />
        </section>
    </div>
</x-layouts.teacher>
