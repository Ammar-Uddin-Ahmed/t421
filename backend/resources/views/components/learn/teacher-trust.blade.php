@props(['tutor'])
{{-- F-062: whether the teacher's credentials were checked, the average rating once enough learners have rated, and
     (adults only) a star rating. Stars only: there is no text to moderate. --}}
@php
    $trust = \App\Services\TeacherService::trust($tutor);
    $viewer = auth()->user();
    $canRate = $viewer && ! $viewer->isMinor() && $trust['verified'] && \App\Services\TeacherService::taught($tutor, $viewer);
    $mine = $canRate ? (int) \App\Models\TutorRating::query()->where('tutor_id', $tutor->id)->where('learner_id', $viewer->id)->value('stars') : 0;
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
@endphp
<div class="mt-3 flex flex-col items-center gap-2" data-teacher-trust>
    @if ($trust['verified'])
        <x-ui.chip tone="ok" icon="shield-check" data-teacher-verified>{{ __('Verified teacher') }}</x-ui.chip>
    @else
        <x-ui.chip tone="dim" data-teacher-unverified>{{ __('Credentials not yet checked') }}</x-ui.chip>
    @endif
    @if ($trust['rating'])
        <p class="text-[13.5px] text-ink2" data-teacher-rating>{{ __(':average out of 5 from :count learners', ['average' => number_format($trust['rating']['average'], 1), 'count' => $trust['rating']['count']]) }}</p>
    @endif
    @if ($canRate)
        <form method="POST" action="{{ route('teachers.rate', $tutor) }}" class="mt-1 flex flex-col items-center gap-2" data-teacher-rate>
            @csrf
            <fieldset>
                <legend class="text-[13px] font-semibold text-ink2">{{ $mine ? __('Your rating') : __('Rate your teacher') }}</legend>
                <div class="mt-1 flex justify-center gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <label class="grid h-11 w-11 cursor-pointer place-items-center rounded-full has-[:checked]:bg-gold-t has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--accent)]">
                            <input type="radio" name="stars" value="{{ $i }}" class="sr-only" @checked($mine === $i) required>
                            <span aria-hidden="true" class="text-[22px] {{ $i <= $mine ? 'text-gold-d' : 'text-ink2' }}">★</span>
                            <span class="sr-only">{{ trans_choice(':count star|:count stars', $i, ['count' => $i]) }}</span>
                        </label>
                    @endfor
                </div>
            </fieldset>
            <button type="submit" class="btn-outline min-h-[44px] cursor-pointer rounded-full px-5 text-[14px] font-semibold {{ $focus }}">{{ __('Save rating') }}</button>
        </form>
    @endif
</div>
