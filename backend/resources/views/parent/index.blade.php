<x-layouts.app :title="__('Parent portal')">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <h1 class="text-[28px] font-semibold leading-tight">{{ __('Parent portal') }}</h1>
        @if (session('status'))<p class="mt-3 rounded-2xl bg-card p-3 text-[14px] text-ink2" role="status">{{ session('status') }}</p>@endif

        @unless (auth()->user()->hasVerifiedEmail())
            <x-ui.card class="mt-6 space-y-3">
                <p class="text-[15px]">{{ __('Confirm your email address to give consent for your child. We sent a link to :email.', ['email' => auth()->user()->email]) }}</p>
                <form method="POST" action="{{ route('parent.verification.resend') }}">@csrf<x-ui.button type="submit" variant="quiet" size="sm">{{ __('Send the link again') }}</x-ui.button></form>
            </x-ui.card>
        @endunless

        <h2 class="mt-8 text-[18px] font-semibold">{{ __('Your children') }}</h2>
        <div class="mt-3 space-y-3">
            @forelse ($children as $child)
                <x-ui.card class="flex items-center justify-between gap-3">
                    <div><p class="text-[16px] font-semibold">{{ $child->nickname }}</p><p class="text-[13.5px] text-ink2">{{ __('Age') }} {{ $child->age_band->value }}</p></div>
                    <x-ui.button :href="route('parent.children.show', $child)" variant="quiet" size="sm">{{ __('Open') }}</x-ui.button>
                </x-ui.card>
            @empty
                <p class="text-[15px] text-ink2">{{ __('No child profiles yet.') }}</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('parent.children.store') }}" class="mt-8">
            @csrf
            <x-ui.card class="space-y-4 p-6">
                <h2 class="text-[18px] font-semibold">{{ __('Add a child') }}</h2>
                <p class="text-[13.5px] text-ink2">{{ __('We only keep a nickname and an age range. No date of birth, no photo.') }}</p>
                <x-ui.text-field name="nickname" :label="__('Nickname')" :value="old('nickname')" :error="$errors->first('nickname')" required maxlength="30" />
                <div class="flex flex-col gap-1.5">
                    <label for="age_band" class="text-[14px] font-semibold">{{ __('Age range') }}</label>
                    <select id="age_band" name="age_band" class="min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)]">
                        @foreach ($bands as $band)<option value="{{ $band->value }}" @selected(old('age_band') === $band->value)>{{ $band->value }}</option>@endforeach
                    </select>
                </div>
                <x-ui.button type="submit" press>{{ __('Add child') }}</x-ui.button>
            </x-ui.card>
        </form>
    </div>
</x-layouts.app>
