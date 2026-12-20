<x-layouts.app :title="__('Create your account')">
    @php
        $initialTrack = old('preferred_track_id', optional($tracks->firstWhere('code', $selectedTrack))->id);
        // On Lisan Pro / Lisan Quran only that site's track is offered: the track step is skipped but the field is still submitted.
        $lockedTrack = $tracks->count() === 1 ? $tracks->first() : null;
        $initialTrack ??= $lockedTrack?->id;
        $firstStep = $lockedTrack ? 2 : 1;
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Sign-up (design v5): a stepped form card beside the arch brand panel. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14" x-data="{ step: {{ $errors->any() ? 3 : $firstStep }}, track: {{ $initialTrack ?? 'null' }}, type: '{{ old('learner_type', 'general') }}' }">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[560px] rounded-[32px] p-7 sm:p-10">
                <div class="flex items-center justify-between gap-4">
                    <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Create your account') }}</p>
                    <div class="flex w-24 items-center gap-1.5" aria-hidden="true">
                        @foreach (range($firstStep, 3) as $i)
                            <span class="h-1.5 flex-1 rounded-full" :class="{{ $i }} <= step ? 'bg-[var(--gold)]' : 'bg-track'"></span>
                        @endforeach
                    </div>
                </div>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Start learning Arabic') }}</h1>

                @if ($lockedTrack)
                    <div class="mt-5 flex items-center gap-3 rounded-2xl bg-[var(--accent-t)] px-4 py-3">
                        <x-logo-star :variant="$lockedTrack->isQuran() ? 'em' : 'teal'" class="h-9 w-9" />
                        <span class="min-w-0 flex-1"><span class="block text-[12.5px] text-ink2">{{ __('You are joining') }}</span><span class="block text-[15.5px] font-semibold">{{ $lockedTrack->tr('name') }}</span></span>
                        <span class="text-[13px] text-ink2"><bdi>{{ app()->getLocale() === 'ar' ? $lockedTrack->name_en : $lockedTrack->name_ar }}</bdi></span>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="mt-8">
                    @csrf
                    <input type="hidden" name="preferred_track_id" :value="track">
                    <input type="hidden" name="learner_type" :value="type">

                    @unless ($lockedTrack)
                        {{-- Step 1: track --}}
                        <div x-show="step === 1">
                            <h2 class="text-[20px] font-semibold leading-[1.25]">{{ __('What would you like to learn?') }}</h2>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                @foreach ($tracks as $track)
                                    @php($isQuran = $track->isQuran())
                                    <button type="button" @click="track = {{ $track->id }}; step = 2" class="flex flex-col items-start rounded-[22px] border border-line bg-card p-5 text-start transition hover:border-[var(--gold)] {{ $focus }}" :class="track === {{ $track->id }} ? '{{ $isQuran ? 'shadow-[inset_0_0_0_2px_var(--em)]' : 'shadow-[inset_0_0_0_2px_var(--teal)]' }}' : ''">
                                        <x-logo-star :variant="$isQuran ? 'em' : 'teal'" class="h-10 w-10" />
                                        <p class="mt-3 text-[13.5px] text-ink2"><bdi>{{ app()->getLocale() === 'ar' ? $track->name_en : $track->name_ar }}</bdi></p>
                                        <p class="text-lg font-semibold">{{ $track->tr('name') }}</p>
                                        <p class="mt-1 text-[13.5px] text-ink2">{{ $track->tr('tagline') }}</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endunless

                    {{-- Step 2: learner type --}}
                    <div @if (! $lockedTrack) x-cloak @endif x-show="step === 2">
                        <h2 class="text-[20px] font-semibold leading-[1.25]">{{ __('Who is learning?') }}</h2>
                        <div class="mt-4 grid gap-3">
                            @foreach ([
                                ['professional', 'briefcase', __('A working professional'), __('I need Arabic for my job or business.')],
                                ['general', 'user', __('Just me, for personal growth'), __('I want to understand Arabic for myself.')],
                            ] as [$value, $icon, $heading, $text])
                                <button type="button" @click="type = '{{ $value }}'; step = 3" class="flex min-h-[64px] items-center gap-4 rounded-[20px] border border-line bg-card p-4 text-start transition hover:border-[var(--gold)] {{ $focus }}" :class="type === '{{ $value }}' ? 'shadow-[inset_0_0_0_2px_var(--accent)]' : ''">
                                    <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon :name="$icon" class="h-5 w-5" /></span>
                                    <span class="flex-1"><span class="block font-semibold">{{ $heading }}</span><span class="text-[13.5px] text-ink2">{{ $text }}</span></span>
                                    <x-ui.icon name="chevron" class="h-4 w-4 text-ink2 rtl:rotate-180" />
                                </button>
                            @endforeach
                        </div>
                        @unless ($lockedTrack)
                            <x-ui.button variant="quiet" class="mt-4" icon="back" @click="step = 1">{{ __('Back') }}</x-ui.button>
                        @endunless
                    </div>

                    {{-- Step 3: account --}}
                    <div x-cloak x-show="step === 3" class="space-y-4">
                        <x-ui.text-field name="name" :label="__('Full name')" :value="old('name')" :error="$errors->first('name')" required autocomplete="name" />
                        <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autocomplete="email" />
                        {{-- D-5: neutral age question; no hint of any cut-off. Only an age range is kept. --}}
                        <x-ui.text-field name="age" type="number" inputmode="numeric" min="3" max="120" :label="__('How old are you?')" :value="old('age')" :error="$errors->first('age')" required />
                        <div x-show="type === 'professional'"><x-ui.text-field name="company_name" :label="__('Company (optional)')" :value="old('company_name')" /></div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.text-field name="password" type="password" :label="__('Password')" :error="$errors->first('password')" required autocomplete="new-password" />
                            <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
                        </div>
                        @error('preferred_track_id')<p class="flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ __('Please choose a track.') }}</p>@enderror
                        <div class="flex items-center justify-between gap-3 pt-2">
                            <x-ui.button variant="quiet" icon="back" @click="step = 2">{{ __('Back') }}</x-ui.button>
                            <button type="submit" class="btn-gold inline-flex min-h-[52px] items-center gap-2 rounded-full px-7 text-[15.5px] font-semibold {{ $focus }}">{{ __('Create account') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></button>
                        </div>
                    </div>
                </form>

                <p class="mt-8 border-t border-line pt-6 text-center text-[14.5px] text-ink2">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Log in') }}</a></p>
                <p class="mt-1 text-center text-[14px] text-ink2">{{ __('Appointed as a scholar by Lisan?') }} <a href="{{ route('register.scholar') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline" data-testid="scholar-signup-link">{{ __('Create a scholar account') }}</a></p>
            </div>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[680px]" :title="__('Your first live class could be')" :highlight="__('this week.')" :lead="__('Create an account, pick a course and reserve your seat in the next cohort.')" />
    </div>
</x-layouts.app>
