<x-layouts.app :title="__('Create your account')">
    @php
        $initialTrack = old('preferred_track_id', optional($tracks->firstWhere('code', $selectedTrack))->id);
    @endphp
    <div class="mx-auto max-w-2xl px-4 py-12" x-data="{ step: {{ $errors->any() ? 3 : 1 }}, track: {{ $initialTrack ?? 'null' }}, type: '{{ old('learner_type', 'general') }}' }">
        <div class="text-center">
            <x-logo-mark class="mx-auto h-12 w-12" />
            <h1 class="mt-4 text-2xl font-extrabold">{{ __('Start learning Arabic') }}</h1>
            <div class="mx-auto mt-4 flex max-w-xs items-center gap-2">
                <template x-for="i in 3"><span class="h-1.5 flex-1 rounded-full" :class="i <= step ? 'bg-brand-700' : 'bg-sand-200'"></span></template>
            </div>
        </div>

        <form method="POST" action="{{ route('register') }}" class="mt-8">
            @csrf
            <input type="hidden" name="preferred_track_id" :value="track">
            <input type="hidden" name="learner_type" :value="type">

            {{-- Step 1: track --}}
            <div x-show="step === 1">
                <h2 class="text-lg font-bold">{{ __('What would you like to learn?') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($tracks as $track)
                        @php($isQuran = $track->isQuran())
                        <button type="button" @click="track = {{ $track->id }}; step = 2" class="card p-5 text-start transition hover:shadow-md" :class="track === {{ $track->id }} ? '{{ $isQuran ? 'ring-2 ring-quran-600' : 'ring-2 ring-pro-600' }}' : ''">
                            <x-logo-mark :variant="$isQuran ? 'quran' : 'pro'" class="h-10 w-10" />
                            <p class="mt-3 text-sm text-muted"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                            <p class="text-lg font-bold">{{ $track->tr('name') }}</p>
                            <p class="mt-1 text-sm text-muted">{{ $track->tr('tagline') }}</p>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Step 2: learner type --}}
            <div x-cloak x-show="step === 2">
                <h2 class="text-lg font-bold">{{ __('Who is learning?') }}</h2>
                <div class="mt-4 grid gap-3">
                    @foreach ([
                        ['professional', 'briefcase', __('A working professional'), __('I need Arabic for my job or business.')],
                        ['child', 'users', __('A child (via an Arabic institute)'), __('Enrolling a learner aged 8–12.')],
                        ['general', 'globe', __('Just me, for personal growth'), __('I want to understand Arabic for myself.')],
                    ] as [$value, $icon, $heading, $text])
                        <button type="button" @click="type = '{{ $value }}'; step = 3" class="card flex items-center gap-4 p-4 text-start hover:shadow-md" :class="type === '{{ $value }}' ? 'ring-2 ring-brand-700' : ''">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-100 text-brand-700"><x-lisan-icon :name="$icon" class="h-5 w-5" /></span>
                            <span><span class="block font-semibold">{{ $heading }}</span><span class="text-sm text-muted">{{ $text }}</span></span>
                        </button>
                    @endforeach
                </div>
                <button type="button" @click="step = 1" class="btn btn-ghost mt-4">{{ __('Back') }}</button>
            </div>

            {{-- Step 3: account --}}
            <div x-cloak x-show="step === 3" class="card space-y-4 p-6">
                <div>
                    <label class="label" for="name">{{ __('Full name') }}</label>
                    <input id="name" name="name" value="{{ old('name') }}" required class="input" autocomplete="name">
                    @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="email">{{ __('Email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input" autocomplete="email">
                    @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div x-show="type === 'child'">
                    <label class="label" for="institute_name">{{ __('Institute name (optional)') }}</label>
                    <input id="institute_name" name="institute_name" value="{{ old('institute_name') }}" class="input">
                </div>
                <div x-show="type === 'professional'">
                    <label class="label" for="company_name">{{ __('Company (optional)') }}</label>
                    <input id="company_name" name="company_name" value="{{ old('company_name') }}" class="input">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="password">{{ __('Password') }}</label>
                        <input id="password" name="password" type="password" required class="input" autocomplete="new-password">
                        @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">{{ __('Confirm password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="input" autocomplete="new-password">
                    </div>
                </div>
                @error('preferred_track_id')<p class="text-xs text-danger">{{ __('Please choose a track.') }}</p>@enderror
                <div class="flex items-center justify-between pt-2">
                    <button type="button" @click="step = 2" class="btn btn-ghost">{{ __('Back') }}</button>
                    <button class="btn btn-primary">{{ __('Create account') }}</button>
                </div>
            </div>
        </form>
        <p class="mt-6 text-center text-sm text-muted">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-700">{{ __('Log in') }}</a></p>
    </div>
</x-layouts.app>
