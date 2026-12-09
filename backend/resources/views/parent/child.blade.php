<x-layouts.app :title="$child->nickname">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('parent.home') }}" class="text-[14px] font-semibold text-teal-x underline-offset-4 hover:underline">{{ __('Back') }}</a>
        <h1 class="mt-2 text-[28px] font-semibold leading-tight">{{ $child->nickname }} <span class="text-[16px] font-normal text-ink2">{{ __('Age') }} {{ $child->age_band->value }}</span></h1>
        @if (session('status'))<p class="mt-3 rounded-2xl bg-card p-3 text-[14px] text-ink2" role="status">{{ session('status') }}</p>@endif
        @error('consent')<p class="mt-3 text-[14px] font-medium text-bad" role="alert">{{ $message }}</p>@enderror

        <x-ui.card class="mt-6 space-y-3 p-6">
            <h2 class="text-[18px] font-semibold">{{ __('Consent') }}</h2>
            @if ($consent['has_consent'])
                <p class="text-[15px]">{{ __('Consent given on :date (policy :version).', ['date' => \Illuminate\Support\Carbon::parse($consent['consented_at'])->toFormattedDateString(), 'version' => $consent['current_version']]) }}</p>
                <form method="POST" action="{{ route('parent.children.consent.withdraw', $child) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="quiet">{{ __('Withdraw consent') }}</x-ui.button></form>
            @else
                <p class="text-[15px] text-ink2">{{ $consent['withdrawn_at'] ? __('Consent was withdrawn. Your child cannot use the app until you give it again.') : __('Your child cannot use the app until you give consent.') }}</p>
                <form method="POST" action="{{ route('parent.children.consent.give', $child) }}" class="space-y-3">
                    @csrf
                    <label class="flex min-h-[44px] items-start gap-2.5 text-[15px]"><input type="checkbox" name="guardian_declaration" value="1" class="mt-1 h-5 w-5 rounded accent-[var(--teal)]" required> {{ __('I am this child\'s parent or legal guardian.') }}</label>
                    <label class="flex min-h-[44px] items-start gap-2.5 text-[15px]"><input type="checkbox" name="special_category_notice" value="1" class="mt-1 h-5 w-5 rounded accent-[var(--teal)]" required> {{ __('I understand that religious learning activity is sensitive data and agree to its use as described in the privacy notice.') }}</label>
                    <p class="text-[12.5px] text-ink2">{{ __('Consent text version :version (draft pending legal review).', ['version' => $policyVersion]) }}</p>
                    <x-ui.button type="submit" press :disabled="! auth()->user()->hasVerifiedEmail()">{{ __('Give consent') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>

        <x-ui.card class="mt-6 space-y-3 p-6">
            <h2 class="text-[18px] font-semibold">{{ __('Progress') }}</h2>
            @if ($readerEnabled)
                <p class="text-[15px]">{{ __('Ayat read: :n', ['n' => $ayatRead]) }}</p>
                @if ($position)<p class="text-[14px] text-ink2">{{ __('Last read: surah :s, ayah :a', ['s' => $position->surah, 'a' => $position->ayah]) }}</p>@endif
                <ul class="space-y-1 text-[14px] text-ink2">
                    @forelse ($events as $event)<li>{{ $event->occurred_at->toDayDateTimeString() }}: {{ __('surah :s, ayat :a to :b', ['s' => $event->surah, 'a' => $event->ayah_from, 'b' => $event->ayah_to]) }}</li>@empty<li>{{ __('Nothing yet.') }}</li>@endforelse
                </ul>
            @else
                <p class="text-[15px] text-ink2">{{ __('Reading activity will appear here once the reader is available.') }}</p>
            @endif
        </x-ui.card>

        <form method="POST" action="{{ route('parent.children.destroy', $child) }}" class="mt-6" onsubmit="return confirm('{{ __('Delete this profile and all its progress?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="quiet">{{ __('Delete profile') }}</x-ui.button></form>
    </div>
</x-layouts.app>
