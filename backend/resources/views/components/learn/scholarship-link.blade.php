@props(['course'])
{{-- F-098: shown in the enrolment card only while the scholarships flag is on, to signed-in adults, for a paid course. --}}
@php($user = auth()->user())
@if ($user && ! $user->isMinor() && bccomp((string) $course->price, '0', 2) > 0 && app(\App\Services\Features::class)->enabled('scholarships'))
    @php($latest = \App\Models\Scholarship::where('user_id', $user->id)->where('course_id', $course->id)->latest()->first())
    <p class="mt-3 text-[13.5px]" data-scholarship-link>
        @if ($latest?->status === 'awarded')
            <span class="font-semibold text-ok">{{ __(':percent% scholarship awarded. It comes off when you enrol.', ['percent' => $latest->percent]) }}</span>
        @else
            <a href="{{ route('scholarships.show', $course) }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline underline-offset-2">{{ $latest?->status === 'pending' ? __('Scholarship request sent: see its status') : __('Is the fee hard for you? Ask for a scholarship') }}</a>
        @endif
    </p>
@endif
