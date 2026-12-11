<x-layouts.learner :title="$assignment->title">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Assignment (F-070): the tutor's instructions, the learner's answer (editable until graded), then the grade. --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('learn.show', $enrollment) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-medium text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $enrollment->course->tr('title') }}</a>

        <header class="mt-4">
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Assignment') }}</p>
            <h1 class="mt-2 text-[32px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ $assignment->title }}</h1>
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($assignment->due_at)<x-ui.chip :tone="$assignment->isOverdue() ? 'bad' : 'dim'" icon="calendar">{{ __('Due :date', ['date' => $assignment->due_at->translatedFormat('j M Y, H:i')]) }}</x-ui.chip>@endif
                <x-ui.chip tone="dim">{{ __('Out of :max', ['max' => $assignment->max_score]) }}</x-ui.chip>
            </div>
        </header>

        <section class="card-lift mt-6 rounded-[24px] p-6">
            <h2 class="sr-only">{{ __('Instructions') }}</h2>
            <div class="whitespace-pre-line text-[15.5px] leading-relaxed" dir="auto">{{ $assignment->instructions }}</div>
        </section>

        @if ($submission?->isGraded())
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6" data-testid="assignment-grade">
                <h2 class="text-[17px] font-semibold">{{ __('Your grade') }}</h2>
                <p class="mt-2 text-[30px] font-semibold tabular-nums"><bdi>{{ $submission->score }} / {{ $assignment->max_score }}</bdi></p>
                @if ($submission->feedback)<p class="mt-2 whitespace-pre-line text-[15px]" dir="auto">{{ $submission->feedback }}</p>@endif
            </section>
            <section class="card-lift mt-6 rounded-[24px] p-6">
                <h2 class="text-[17px] font-semibold">{{ __('Your answer') }}</h2>
                <div class="mt-2 whitespace-pre-line text-[15px]" dir="auto">{{ $submission->body }}</div>
            </section>
        @else
            <form method="POST" action="{{ route('learn.assignment.submit', [$enrollment, $assignment]) }}" class="card-lift mt-6 rounded-[24px] p-6">@csrf
                <label for="body" class="text-[17px] font-semibold">{{ __('Your answer') }}</label>
                @if ($submission)<p class="mt-1 text-[13px] text-ink2">{{ __('Submitted :date. You can change it until your tutor grades it.', ['date' => $submission->submitted_at->translatedFormat('j M, H:i')]) }}</p>@endif
                <textarea id="body" name="body" rows="8" required maxlength="10000" dir="auto" class="mt-3 block w-full rounded-2xl border-0 bg-paper px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">{{ old('body', $submission?->body) }}</textarea>
                @error('body')<p class="mt-2 text-[13.5px] text-bad">{{ $message }}</p>@enderror
                <button type="submit" class="btn-gold mt-4 inline-flex min-h-[52px] cursor-pointer items-center rounded-full px-7 text-[15px] font-semibold {{ $focus }}">{{ $submission ? __('Update my answer') : __('Hand in') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
