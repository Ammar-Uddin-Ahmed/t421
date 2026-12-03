<x-layouts.app :title="__('Create your account')">
    @php
        $initialTrack = old('preferred_track_id', optional($tracks->firstWhere('code', $selectedTrack))->id);
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    <div class="mx-auto max-w-2xl px-4 py-12" x-data="{ step: {{ $errors->any() ? 3 : 1 }}, track: {{ $initialTrack ?? 'null' }}, type: '{{ old('learner_type', 'general') }}' }">
        <div class="text-center">
            <x-logo-star class="mx-auto h-12 w-12" />
            <h1 class="mt-4 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Start learning Arabic') }}</h1>
            <div class="mx-auto mt-4 flex max-w-xs items-center gap-2" aria-hidden="true">
                <template x-for="i in 3"><span class="h-2 flex-1 rounded-full" :class="i <= step ? 'bg-teal' : 'bg-track'"></span></template>
            </div>
        </div>

        <form method="POST" action="{{ route('register') }}" class="mt-8">
            @csrf
            <input type="hidden" name="preferred_track_id" :value="track">
            <input type="hidden" name="learner_type" :value="type">

            {{-- Step 1: track --}}
            <div x-show="step === 1">
                <h2 class="text-[22px] font-semibold leading-[1.25]">{{ __('What would you like to learn?') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($tracks as $track)
                        @php($isQuran = $track->isQuran())
                        <button type="button" @click="track = {{ $track->id }}; step = 2" class="flex flex-col items-start rounded-[20px] border border-line bg-card p-5 text-start {{ $focus }}" :class="track === {{ $track->id }} ? '{{ $isQuran ? 'shadow-[inset_0_0_0_2px_var(--em)]' : 'shadow-[inset_0_0_0_2px_var(--teal)]' }}' : ''">
                            <x-logo-star :variant="$isQuran ? 'em' : 'teal'" class="h-10 w-10" />
                            <p class="mt-3 text-[13.5px] text-ink2"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                            <p class="text-lg font-semibold">{{ $track->tr('name') }}</p>
                            <p class="mt-1 text-[13.5px] text-ink2">{{ $track->tr('tagline') }}</p>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Step 2: learner type --}}
            <div x-cloak x-show="step === 2">
                <h2 class="text-[22px] font-semibold leading-[1.25]">{{ __('Who is learning?') }}</h2>
                <div class="mt-4 grid gap-3">
                    @foreach ([
                        ['professional', 'briefcase', __('A working professional'), __('I need Arabic for my job or business.')],
                        ['child', 'group', __('A child (via an Arabic institute)'), __('Enrolling a learner aged 8–12.')],
                        ['general', 'user', __('Just me, for personal growth'), __('I want to understand Arabic for myself.')],
                    ] as [$value, $icon, $heading, $text])
                        <button type="button" @click="type = '{{ $value }}'; step = 3" class="flex min-h-[60px] items-center gap-4 rounded-[20px] border border-line bg-card p-4 text-start {{ $focus }}" :class="type === '{{ $value }}' ? 'shadow-[inset_0_0_0_2px_var(--teal)]' : ''">
                            <x-ui.icon-tile :icon="$icon" size="44" />
                            <span><span class="block font-semibold">{{ $heading }}</span><span class="text-[13.5px] text-ink2">{{ $text }}</span></span>
                        </button>
                    @endforeach
                </div>
                <x-ui.button variant="quiet" class="mt-4" icon="back" @click="step = 1">{{ __('Back') }}</x-ui.button>
            </div>

            {{-- Step 3: account --}}
            <x-ui.card x-cloak x-show="step === 3" class="space-y-4 p-6">
                <x-ui.text-field name="name" :label="__('Full name')" :value="old('name')" :error="$errors->first('name')" required autocomplete="name" />
                <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autocomplete="email" />
                <div x-show="type === 'child'"><x-ui.text-field name="institute_name" :label="__('Institute name (optional)')" :value="old('institute_name')" /></div>
                <div x-show="type === 'professional'"><x-ui.text-field name="company_name" :label="__('Company (optional)')" :value="old('company_name')" /></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.text-field name="password" type="password" :label="__('Password')" :error="$errors->first('password')" required autocomplete="new-password" />
                    <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
                </div>
                @error('preferred_track_id')<p class="flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ __('Please choose a track.') }}</p>@enderror
                <div class="flex items-center justify-between pt-2">
                    <x-ui.button variant="quiet" icon="back" @click="step = 2">{{ __('Back') }}</x-ui.button>
                    <x-ui.button type="submit" press>{{ __('Create account') }}</x-ui.button>
                </div>
            </x-ui.card>
        </form>
        <p class="mt-6 text-center text-[14px] text-ink2">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-teal-x underline-offset-4 hover:underline">{{ __('Log in') }}</a></p>
    </div>
</x-layouts.app>
