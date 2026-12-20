<x-layouts.app :title="__('Parent portal')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- Parent portal (design v5): a soft gold band with the title, then each child as an arch card with the consent state,
         and the add-a-child form on the side. We keep only a nickname and an age band per child. --}}
    <section class="wash-gold border-b border-line">
        <div class="mx-auto max-w-[1240px] px-4 py-12 sm:px-8 lg:py-16">
            <x-site.heading level="h1" :eyebrow="__('Parent controls')" :title="__('Parent portal')" :lead="__('Children learn under a parent account. Nothing is shared without consent.')" />
            <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-[14.5px]">
                @foreach ([__('We only keep a nickname and an age range. No date of birth, no photo.'), __('Children never appear on the leaderboard.')] as $line)
                    <li class="flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-ok-t text-ok"><x-ui.icon name="check" class="h-3.5 w-3.5" /></span>{{ $line }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    <div class="mx-auto max-w-[1240px] px-4 pb-20 pt-10 sm:px-8">
        @if (session('status'))<p class="mb-6 flex items-center gap-2 rounded-2xl bg-ok-t px-4 py-3 text-[14px] font-medium text-ok" role="status"><x-ui.icon name="check" class="h-4 w-4" />{{ session('status') }}</p>@endif

        @unless (auth()->user()->hasVerifiedEmail())
            <div class="frame-gold mb-8 flex flex-wrap items-center gap-4 rounded-[24px] bg-gold-t p-5">
                <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-card text-gold-x"><x-ui.icon name="info" class="h-5 w-5" /></span>
                <p class="min-w-0 flex-1 text-[15px]">{{ __('Confirm your email address to give consent for your child. We sent a link to :email.', ['email' => auth()->user()->email]) }}</p>
                <form method="POST" action="{{ route('parent.verification.resend') }}">@csrf<button type="submit" class="btn-outline inline-flex min-h-[44px] cursor-pointer items-center rounded-full bg-card px-5 text-[14px] font-semibold {{ $focus }}">{{ __('Send the link again') }}</button></form>
            </div>
        @endunless

        <div class="grid gap-10 lg:grid-cols-12">
            <section class="min-w-0 lg:col-span-8" aria-labelledby="children-heading">
                <h2 id="children-heading" class="text-[26px] font-semibold tracking-[-0.02em]">{{ __('Your children') }}</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @forelse ($children as $child)
                        @php($consented = $child->hasActiveConsent())
                        <a href="{{ route('parent.children.show', $child) }}" class="card-lift group flex items-center gap-5 rounded-[28px] p-5 text-ink no-underline transition motion-safe:hover:-translate-y-0.5 {{ $focus }}">
                            <span class="arch-sm frame-gold relative grid h-28 w-24 flex-none place-items-center overflow-hidden bg-[var(--accent-t)] text-[var(--accent-ink)]" aria-hidden="true">
                                <x-star-pattern light />
                                <span class="relative text-[30px] font-semibold">{{ mb_strtoupper(mb_substr($child->nickname, 0, 1)) }}</span>
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col gap-1.5">
                                <span class="truncate text-[19px] font-semibold">{{ $child->nickname }}</span>
                                <span class="text-[13.5px] text-ink2">{{ __('Age') }} <bdi>{{ $child->age_band->value }}</bdi></span>
                                <x-ui.chip :tone="$consented ? 'ok' : 'gold'" :icon="$consented ? 'shield-check' : 'info'" class="self-start !min-h-[26px] !text-[12px]">{{ $consented ? __('Consent given') : __('Consent needed') }}</x-ui.chip>
                                <span class="mt-1 inline-flex items-center gap-1 text-[14px] font-semibold text-[var(--accent-ink)]">{{ __('Open') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></span>
                            </span>
                        </a>
                    @empty
                        <div class="card-lift col-span-full rounded-[28px] p-10 text-center">
                            <span class="arch-sm frame-gold mx-auto grid h-24 w-20 place-items-center bg-gold-t text-gold-x"><x-ui.icon name="group" class="h-8 w-8" /></span>
                            <p class="mt-4 text-[15px] text-ink2">{{ __('No child profiles yet.') }}</p>
                        </div>
                    @endforelse
                </div>

                {{-- Family challenge (F-082): one cooperative weekly goal for the whole family. No ranking, no other families. --}}
                <section class="wash-gold frame-gold mt-8 rounded-[28px] p-6" aria-labelledby="family-heading" data-testid="family-challenge">
                    <h2 id="family-heading" class="text-[20px] font-semibold">{{ __('Family challenge') }}</h2>
                    <p class="mt-1 text-[14px] text-ink2">{{ __('Set a goal of learning days this week. A day counts when you or a child with consent learns something.') }}</p>
                    @if ($challenge)
                        <p class="mt-4 text-[17px] font-semibold" data-testid="family-progress">{{ __(':done of :goal family learning days', ['done' => $challenge['done_days'], 'goal' => $challenge['goal_days']]) }}</p>
                        @if ($challenge['reached'])<p class="mt-1 text-[14px] font-medium text-[var(--accent-ink)]">{{ __('Goal reached this week. Well done, everyone!') }}</p>@endif
                        <ol class="mt-3 flex gap-2" aria-label="{{ __('This week') }}">
                            @foreach ($challenge['days'] as $day)
                                @php($date = \Illuminate\Support\Carbon::parse($day['date'])->locale(app()->getLocale()))
                                <li class="grid h-11 w-11 place-items-center rounded-full text-[13px] font-semibold {{ $day['done'] ? 'bg-[var(--accent)] text-white' : 'bg-card text-ink2 shadow-[inset_0_0_0_1.5px_var(--line2)]' }}">
                                    <span aria-hidden="true">{{ mb_substr($date->translatedFormat('D'), 0, 2) }}</span>
                                    <span class="sr-only">{{ $date->translatedFormat('l') }}: {{ $day['done'] ? __('Done') : __('No activity') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <form method="POST" action="{{ route('parent.challenge.update') }}" class="mt-5 flex flex-wrap items-end gap-3">@csrf @method('PUT')
                        <div class="flex flex-col gap-1.5">
                            <label for="goal_days" class="text-[14px] font-semibold">{{ __('Learning days this week') }}</label>
                            <select id="goal_days" name="goal_days" class="min-h-[48px] rounded-2xl border-0 bg-card px-4 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)] {{ $focus }}">
                                @for ($n = 1; $n <= 7; $n++)<option value="{{ $n }}" @selected(($challenge['goal_days'] ?? 3) === $n)>{{ $n }}</option>@endfor
                            </select>
                        </div>
                        <button type="submit" class="btn-gold inline-flex min-h-[48px] cursor-pointer items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ $challenge ? __('Change the goal') : __('Start the challenge') }}</button>
                    </form>
                    @error('goal_days')<p class="mt-2 text-[13.5px] text-bad">{{ $message }}</p>@enderror
                </section>
            </section>

            <aside class="min-w-0 lg:col-span-4">
                @feature('parent_registration')
                <form method="POST" action="{{ route('parent.children.store') }}" class="card-lift space-y-4 rounded-[28px] p-6 lg:sticky lg:top-28">
                    @csrf
                    <h2 class="flex items-center gap-3 text-[18px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="plus" class="h-5 w-5" /></span>{{ __('Add a child') }}</h2>
                    <p class="text-[13.5px] text-ink2">{{ __('We only keep a nickname and an age range. No date of birth, no photo.') }}</p>
                    <x-ui.text-field name="nickname" :label="__('Nickname')" :value="old('nickname')" :error="$errors->first('nickname')" required maxlength="30" />
                    <div class="flex flex-col gap-1.5">
                        <label for="age_band" class="text-[14px] font-semibold">{{ __('Age range') }}</label>
                        <select id="age_band" name="age_band" class="min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] {{ $focus }}">
                            @foreach ($bands as $band)<option value="{{ $band->value }}" @selected(old('age_band') === $band->value)>{{ $band->value }}</option>@endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-gold inline-flex min-h-[52px] w-full cursor-pointer items-center justify-center gap-2 rounded-full px-6 text-[15px] font-semibold {{ $focus }}"><x-ui.icon name="plus" class="h-5 w-5" />{{ __('Add child') }}</button>
                </form>
                @else
                <p class="card-lift rounded-[28px] p-6 text-[14.5px] text-ink2" role="status">{{ __('Adding children is paused while we finish parent verification.') }}</p>
                @endfeature
            </aside>
        </div>
    </div>
</x-layouts.app>
