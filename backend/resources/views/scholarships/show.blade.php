<x-layouts.app :title="__('Scholarship')">
    {{-- F-098: one short, optional reason; an administrator decides; an award comes off the next order for this course. --}}
    <div class="mx-auto max-w-[760px] px-4 py-10 sm:px-8">
        <p class="text-[13px] font-semibold uppercase tracking-[0.12em] text-ink2">{{ $course->tr('title') }}</p>
        <h1 class="mt-1 text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('Ask for a scholarship') }}</h1>
        <p class="mt-2 text-[15.5px] text-ink2">{{ __('If the fee is hard for you, ask for help. A person on our team reads every request. If we award a scholarship, the discount is taken off when you enrol in this course.') }}</p>

        @if (session('status'))
            <p class="mt-5 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status">{{ session('status') }}</p>
        @endif
        @error('course')<p class="mt-5 rounded-2xl bg-bad-t px-4 py-3 text-[14.5px] text-bad" role="alert">{{ $message }}</p>@enderror

        @php($open = $requests->first(fn ($r) => in_array($r->status, \App\Models\Scholarship::OPEN, true)))
        @unless ($open)
            <form method="POST" action="{{ route('scholarships.store', $course) }}" class="mt-6 space-y-3">
                @csrf
                <label for="reason" class="block text-[14px] font-semibold">{{ __('Anything you want us to know (optional)') }}</label>
                <p id="reason-hint" class="text-[13.5px] text-ink2">{{ __('A sentence or two is enough. Please do not send documents or details about your health or family.') }}</p>
                <textarea id="reason" name="reason" maxlength="600" rows="3" aria-describedby="reason-hint" class="w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]" dir="auto">{{ old('reason') }}</textarea>
                @error('reason')<p class="text-[13.5px] text-bad">{{ $message }}</p>@enderror
                <button type="submit" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold">{{ __('Send the request') }}</button>
            </form>
        @endunless

        <h2 class="mt-10 text-[20px] font-semibold">{{ __('Your requests') }}</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($requests as $r)
                <li class="rounded-2xl border border-line p-4" data-scholarship-status="{{ $r->status }}">
                    <p class="text-[15px] font-semibold">
                        @switch($r->status)
                            @case('awarded') {{ __(':percent% scholarship awarded. It comes off when you enrol.', ['percent' => $r->percent]) }} @break
                            @case('used') {{ __(':percent% scholarship used.', ['percent' => $r->percent]) }} @break
                            @case('declined') {{ __('Not awarded this time.') }} @break
                            @case('withdrawn') {{ __('Withdrawn') }} @break
                            @default {{ __('Waiting for a decision') }}
                        @endswitch
                    </p>
                    @if ($r->status === 'declined' && $r->decision_note)<p class="mt-1 text-[14px] text-ink2" dir="auto">{{ $r->decision_note }}</p>@endif
                    <p class="mt-1 text-[13px] text-ink2">{{ __('Sent :date', ['date' => $r->created_at->translatedFormat('j M Y')]) }}</p>
                    @if (in_array($r->status, \App\Models\Scholarship::OPEN, true))
                        <form method="POST" action="{{ route('scholarships.withdraw', $r) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="inline-flex min-h-[44px] items-center text-[14px] font-semibold text-[var(--accent-ink)] underline underline-offset-2">{{ __('Withdraw the request') }}</button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="text-[14.5px] text-ink2">{{ __('No requests yet.') }}</li>
            @endforelse
        </ul>
        <p class="mt-8"><a href="{{ route('courses.show', $course) }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline underline-offset-2">{{ __('Back to the course') }}</a></p>
    </div>
</x-layouts.app>
