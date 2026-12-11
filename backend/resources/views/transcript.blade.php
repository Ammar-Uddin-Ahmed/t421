<x-layouts.learner :title="__('My transcript')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Transcript (F-073): every course with progress, quiz and exam results, assignment grades and the certificate.
         Never behind a payment. Printable. --}}
    <div class="mx-auto max-w-[960px] px-4 pb-20 pt-8 sm:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ $user->name }}</p>
                <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('My transcript') }}</h1>
            </div>
            <button type="button" onclick="window.print()" class="btn-outline inline-flex min-h-[44px] cursor-pointer items-center rounded-full px-5 text-[14px] font-semibold print:hidden {{ $focus }}">{{ __('Print') }}</button>
        </header>

        @forelse ($courses as $course)
            <section class="card-lift mt-6 rounded-[24px] p-6" data-testid="transcript-course">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[13px] text-ink2">{{ $course['track'] }} · {{ $course['cohort'] }}</p>
                        <h2 class="text-[20px] font-semibold">{{ $course['course'] }}</h2>
                    </div>
                    <x-ui.chip :tone="$course['certificate'] ? 'gold' : 'dim'">{{ $course['status_label'] }} · <bdi>{{ $course['progress_percent'] }}%</bdi></x-ui.chip>
                </div>

                <h3 class="mt-5 text-[14px] font-semibold uppercase tracking-[0.08em] text-ink2">{{ __('Quizzes and exams') }}</h3>
                <table class="mt-2 w-full text-start text-[14.5px]">
                    <thead class="sr-only"><tr><th>{{ __('Title') }}</th><th>{{ __('Best score') }}</th><th>{{ __('Result') }}</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($course['quizzes'] as $quiz)
                            <tr>
                                <td class="py-2">{{ $quiz['title'] }} @if ($quiz['kind'] === 'exam')<x-ui.chip tone="ind">{{ __('Exam') }}</x-ui.chip>@endif</td>
                                <td class="py-2 text-end tabular-nums">{{ $quiz['best_score_percent'] === null ? '—' : $quiz['best_score_percent'].'%' }}</td>
                                <td class="py-2 text-end">{{ $quiz['attempts'] === 0 ? __('Not taken') : ($quiz['passed'] ? __('Passed') : __('Not passed')) }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-2 text-ink2">{{ __('No quizzes taken yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <h3 class="mt-5 text-[14px] font-semibold uppercase tracking-[0.08em] text-ink2">{{ __('Assignments') }}</h3>
                <ul class="mt-2 divide-y divide-line text-[14.5px]">
                    @forelse ($course['assignments'] as $assignment)
                        <li class="flex justify-between gap-3 py-2"><span>{{ $assignment['title'] }}</span><span class="tabular-nums">{{ $assignment['score'] === null ? __('Waiting for a grade') : $assignment['score'].' / '.$assignment['max_score'] }}</span></li>
                    @empty
                        <li class="py-2 text-ink2">{{ __('No assignments handed in yet.') }}</li>
                    @endforelse
                </ul>

                @if ($course['certificate'])
                    <a href="{{ $course['certificate']['url'] }}" class="btn-gold mt-5 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline print:hidden {{ $focus }}">{{ __('View certificate') }} · <bdi>{{ $course['certificate']['number'] }}</bdi></a>
                @endif
            </section>
        @empty
            <p class="card-lift mt-6 rounded-[24px] p-6 text-ink2">{{ __('Your courses will appear here once you enrol.') }}</p>
        @endforelse
    </div>
</x-layouts.learner>
