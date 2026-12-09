<x-layouts.app :title="__('Ask a scholar')">
    {{-- F-061: questions go to verified human scholars. AI never answers them. Children ask through a parent. --}}
    <div class="mx-auto max-w-[760px] px-4 py-10 sm:px-8">
        <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('Ask a scholar') }}</h1>
        <p class="mt-2 text-[15.5px] text-ink2">{{ __('A qualified scholar reads and answers every question. Answers are not written by AI and can take some days.') }}</p>

        @if (session('status'))
            <p class="mt-5 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('scholar-questions.ask') }}" class="mt-6 space-y-3">
            @csrf
            <label for="question" class="block text-[14px] font-semibold">{{ __('Your question') }}</label>
            <textarea id="question" name="question" required minlength="10" maxlength="2000" rows="4" class="w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]" dir="auto">{{ old('question') }}</textarea>
            @error('question')<p class="text-[13.5px] text-bad">{{ $message }}</p>@enderror
            <button type="submit" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold">{{ __('Send the question') }}</button>
        </form>

        <h2 class="mt-10 text-[20px] font-semibold">{{ __('Your questions') }}</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($questions as $q)
                <li class="rounded-2xl border border-line p-4">
                    <p class="text-[15px]" dir="auto">{{ $q->question }}</p>
                    @if ($q->status === 'answered')
                        <p class="mt-2 whitespace-pre-line rounded-xl bg-sunk p-3 text-[15px]" dir="auto">{{ $q->answer }}</p>
                    @elseif ($q->status === 'declined')
                        <p class="mt-2 text-[14px] text-ink2">{{ __('Not answered') }}: {{ $q->declined_reason }}</p>
                    @else
                        <p class="mt-2 text-[14px] text-ink2">{{ __('Waiting for a scholar') }}</p>
                    @endif
                </li>
            @empty
                <li class="text-[14.5px] text-ink2">{{ __('No questions yet.') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts.app>
