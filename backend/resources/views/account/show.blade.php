<x-layouts.learner :title="__('Account & invoices')">
    @php
        $selectClass = 'min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $sectionTitle = 'flex items-center gap-3 text-[18px] font-semibold';
        $sectionIcon = 'grid h-10 w-10 flex-none place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]';
    @endphp
    {{-- Account (design v5): a soft accent band with the learner's name, then the settings form as three cards
         (profile, learning, invoicing) beside the orders and invoices, which read like receipts. --}}
    <section class="wash-accent border-b border-line">
        <div class="mx-auto flex max-w-[1240px] flex-wrap items-center gap-6 px-4 py-10 sm:px-8 lg:py-14">
            <div class="arch-sm frame-gold relative grid h-28 w-24 flex-none place-items-center overflow-hidden bg-[var(--accent)] text-white">
                <x-star-pattern />
                <span class="relative text-[28px] font-semibold">{{ $user->initials() }}</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Account & invoices') }}</p>
                <h1 class="mt-2 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em] sm:text-[42px]">{{ $user->name }}</h1>
                <p class="mt-1 text-[15px] text-ink2" dir="ltr">{{ $user->email }}</p>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 pb-20 pt-10 sm:px-8 lg:grid-cols-12">
        <form method="POST" action="{{ route('account.update') }}" class="min-w-0 space-y-6 lg:col-span-7">
            @csrf @method('PUT')

            <section class="card-lift space-y-4 rounded-[28px] p-6 sm:p-8">
                <h2 class="{{ $sectionTitle }}"><span class="{{ $sectionIcon }}"><x-ui.icon name="user" class="h-5 w-5" /></span>{{ __('Profile') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.text-field name="name" :label="__('Full name')" :value="old('name', $user->name)" required />
                    <x-ui.text-field name="phone" type="tel" :label="__('Phone')" :value="old('phone', $user->phone)" />
                    <div class="flex flex-col gap-1.5"><label for="locale" class="text-[14px] font-semibold">{{ __('Language') }}</label>
                        <select id="locale" name="locale" class="{{ $selectClass }}"><option value="en" @selected($user->locale === 'en')>English</option><option value="ar" @selected($user->locale === 'ar')>العربية</option><option value="ur" lang="ur" @selected($user->locale === 'ur')>اردو</option></select>
                    </div>
                    <div class="flex flex-col gap-1.5"><label for="timezone" class="text-[14px] font-semibold">{{ __('Time zone') }}</label>
                        <select id="timezone" name="timezone" class="{{ $selectClass }}">
                            @foreach (['Asia/Riyadh', 'Asia/Dubai', 'Asia/Karachi', 'Asia/Kolkata', 'Asia/Jakarta', 'Africa/Cairo', 'Africa/Lagos', 'Europe/London', 'America/New_York'] as $tz)
                                <option value="{{ $tz }}" @selected($user->timezone === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5"><label for="learner_type" class="text-[14px] font-semibold">{{ __('I am learning as') }}</label>
                        <select id="learner_type" name="learner_type" class="{{ $selectClass }}" @disabled($user->studentProfile?->learner_type === \App\Enums\LearnerType::Child)>
                            @foreach ($user->studentProfile?->learner_type === \App\Enums\LearnerType::Child ? [\App\Enums\LearnerType::Child] : \App\Enums\LearnerType::selfSelectable() as $type)
                                <option value="{{ $type->value }}" @selected($user->studentProfile?->learner_type === $type)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5"><label for="gender" class="text-[14px] font-semibold">{{ __('Gender (optional)') }}</label>
                        <select id="gender" name="gender" aria-describedby="gender-help" class="{{ $selectClass }}">
                            <option value="">{{ __('Prefer not to say') }}</option>
                            @foreach (\App\Enums\Gender::cases() as $gender)<option value="{{ $gender->value }}" @selected($user->studentProfile?->gender === $gender)>{{ $gender->label() }}</option>@endforeach
                        </select>
                        <p id="gender-help" class="text-[12.5px] text-ink2">{{ __('Only needed to join a men-only or women-only group. Never shown to other learners.') }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5"><label for="preferred_track_id" class="text-[14px] font-semibold">{{ __('Preferred track') }}</label>
                        <select id="preferred_track_id" name="preferred_track_id" class="{{ $selectClass }}">
                            @foreach ($tracks as $track)<option value="{{ $track->id }}" @selected($user->studentProfile?->preferred_track_id === $track->id)>{{ $track->tr('name') }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-col gap-1.5"><label for="dialect_id" class="text-[14px] font-semibold">{{ __('Preferred accent') }}</label>
                    <select id="dialect_id" name="dialect_id" class="{{ $selectClass }}" aria-describedby="dialect-help">
                        <option value="">{{ __('Any accent') }}</option>
                        @foreach ($dialects as $dialect)<option value="{{ $dialect->id }}" @selected($user->studentProfile?->dialect_id === $dialect->id)>{{ $dialect->tr('name') }}</option>@endforeach
                    </select>
                    <p id="dialect-help" class="text-[13.5px] leading-snug text-ink2">{{ __('We’ll point you to courses taught in your accent.') }}</p>
                </div>
            </section>

            <section class="card-lift space-y-2 rounded-[28px] p-6 sm:p-8">
                <h2 class="{{ $sectionTitle }}"><span class="{{ $sectionIcon }}"><x-ui.icon name="settings" class="h-5 w-5" /></span>{{ __('Learning settings') }}</h2>
                <div class="divide-y divide-line">
                    <div>
                        <input type="hidden" name="show_on_leaderboard" value="0">
                        <x-ui.settings-row :label="__('Show me on the leaderboard')" :sublabel="__('Others only see your first name and last initial.')" icon="trophy" tone="gold">
                            <x-slot:trailing><x-ui.switch name="show_on_leaderboard" value="1" :label="__('Show me on the leaderboard')" :checked="$user->studentProfile?->show_on_leaderboard ?? false" /></x-slot:trailing>
                        </x-ui.settings-row>
                    </div>
                    <div>
                        <input type="hidden" name="quiet_mode" value="0">
                        <x-ui.settings-row :label="__('Quiet mode')" :sublabel="__('No confetti, praise or streak reminders.')" icon="bell">
                            <x-slot:trailing><x-ui.switch name="quiet_mode" value="1" :label="__('Quiet mode')" :checked="(bool) old('quiet_mode', $user->studentProfile?->quiet_mode ?? false)" /></x-slot:trailing>
                        </x-ui.settings-row>
                    </div>
                    {{-- F-044 / F-045 reading aids --}}
                    <div>
                        <input type="hidden" name="show_transliteration" value="0">
                        <x-ui.settings-row :label="__('Show transliteration')" :sublabel="__('Latin letters under each Arabic phrase.')" icon="language">
                            <x-slot:trailing><x-ui.switch name="show_transliteration" value="1" :label="__('Show transliteration')" :checked="(bool) old('show_transliteration', $user->studentProfile?->show_transliteration ?? true)" /></x-slot:trailing>
                        </x-ui.settings-row>
                    </div>
                    <div>
                        <input type="hidden" name="show_tashkeel" value="0">
                        <x-ui.settings-row :label="__('Show vowel marks (tashkeel)')" :sublabel="__('Turn off to practise reading without them.')" icon="book">
                            <x-slot:trailing><x-ui.switch name="show_tashkeel" value="1" :label="__('Show vowel marks (tashkeel)')" :checked="(bool) old('show_tashkeel', $user->studentProfile?->show_tashkeel ?? true)" /></x-slot:trailing>
                        </x-ui.settings-row>
                    </div>
                    <div>
                        <input type="hidden" name="grace_days_enabled" value="0">
                        <x-ui.settings-row :label="__('Grace days')" :sublabel="__('Keep your streak safe on a missed day. Used automatically.')" icon="flame">
                            <x-slot:trailing><x-ui.switch name="grace_days_enabled" value="1" :label="__('Grace days')" :checked="(bool) old('grace_days_enabled', $user->studentProfile?->grace_days_enabled ?? true)" /></x-slot:trailing>
                        </x-ui.settings-row>
                    </div>
                </div>
                <div class="grid gap-4 pt-3 sm:grid-cols-2">
                    <x-ui.text-field name="daily_goal" type="number" min="1" max="20" inputmode="numeric" :label="__('Daily goal')" :helper="__('Phrases to practise each day.')" :value="old('daily_goal', $user->studentProfile?->daily_goal ?? 3)" />
                    <div class="flex flex-col gap-1.5"><label for="teacher_gender_preference" class="text-[14px] font-semibold">{{ __('Teacher preference') }}</label>
                        <select id="teacher_gender_preference" name="teacher_gender_preference" class="{{ $selectClass }}" aria-describedby="teacher-pref-help">
                            @foreach (['any' => __('No preference'), 'women' => __('Women teachers'), 'men' => __('Men teachers')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('teacher_gender_preference', $user->studentProfile?->teacher_gender_preference ?? 'any') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p id="teacher-pref-help" class="text-[13.5px] leading-snug text-ink2">{{ __('Only you can see this.') }}</p>
                    </div>
                </div>
            </section>

            <section class="card-lift space-y-4 rounded-[28px] p-6 sm:p-8">
                <h2 class="{{ $sectionTitle }}"><span class="{{ $sectionIcon }}"><x-ui.icon name="receipt" class="h-5 w-5" /></span>{{ __('Invoice') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.text-field name="company_name" :label="__('Company (for invoices)')" :value="old('company_name', $user->studentProfile?->company_name)" />
                    <x-ui.text-field name="vat_number" :label="__('Company VAT number')" :value="old('vat_number', $user->studentProfile?->vat_number)" dir="ltr" />
                </div>
            </section>

            @if ($errors->any())<p class="flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ $errors->first() }}</p>@endif
            <div class="sticky bottom-4 z-10 flex justify-end">
                <button type="submit" class="btn-gold inline-flex min-h-[56px] cursor-pointer items-center gap-2 rounded-full px-9 text-[16px] font-semibold {{ $focus }}"><x-ui.icon name="check" class="h-5 w-5" />{{ __('Save changes') }}</button>
            </div>
        </form>

        {{-- F-100: sign out on every device --}}
        <form method="POST" action="{{ route('account.sign-out-everywhere') }}" class="card-lift flex flex-wrap items-center justify-between gap-3 rounded-[28px] p-6 sm:p-8 lg:col-span-7" onsubmit="return confirm(@js(__('Sign out on every device, including this one?')))">
            @csrf
            <div class="min-w-0">
                <h2 class="{{ $sectionTitle }}"><span class="{{ $sectionIcon }}"><x-ui.icon name="logout" class="h-5 w-5" /></span>{{ __('Signed-in devices') }}</h2>
                <p class="mt-2 text-[14.5px] text-ink2">{{ __('Lost a phone or used a shared computer? Sign out everywhere, then log in again here.') }}</p>
            </div>
            <button type="submit" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-5 text-[14px] font-semibold">{{ __('Sign out on every device') }}</button>
        </form>

        <section class="min-w-0 lg:col-span-5" aria-labelledby="orders-heading">
            <div class="lg:sticky lg:top-28">
                <h2 id="orders-heading" class="text-[24px] font-semibold tracking-[-0.02em]">{{ __('Orders & invoices') }}</h2>
                <div class="mt-5 space-y-4">
                    @forelse ($orders as $order)
                        <article class="card-lift overflow-hidden rounded-[24px]">
                            <div class="flex items-start justify-between gap-3 p-5">
                                <div class="min-w-0">
                                    <x-ui.chip :tone="$order->course->track->isQuran() ? 'em' : 'teal'" class="!min-h-[26px] !text-[12px]">{{ $order->course->track->tr('name') }}</x-ui.chip>
                                    <p class="mt-2 font-semibold leading-snug">{{ $order->course->tr('title') }}</p>
                                    <p class="text-[13px] text-ink2"><bdi>{{ $order->number }}</bdi> · {{ $order->created_at->translatedFormat('j M Y') }}</p>
                                </div>
                                <div class="text-end">
                                    <p class="text-[18px] font-semibold tabular-nums"><x-money :amount="$order->total" /></p>
                                    <x-ui.chip class="mt-1" :icon="$order->isPaid() ? 'check' : null" :tone="$order->isPaid() ? 'ok' : ($order->status === \App\Enums\OrderStatus::Pending ? 'gold' : 'dim')">{{ $order->status->label() }}</x-ui.chip>
                                </div>
                            </div>
                            @if ($order->invoices->isNotEmpty() || $order->status === \App\Enums\OrderStatus::Pending)
                                <div class="flex flex-wrap gap-2 border-t border-dashed border-line2 bg-paper/60 px-5 py-3">
                                    @foreach ($order->invoices as $invoice)
                                        <a href="{{ route('invoices.download', $invoice) }}" class="btn-outline inline-flex min-h-[44px] items-center gap-2 rounded-full bg-card px-4 text-[13.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="download" class="h-4 w-4" />{{ $invoice->isCreditNote() ? __('Credit note') : __('Invoice') }} <bdi>{{ $invoice->number }}</bdi></a>
                                    @endforeach
                                    @if ($order->status === \App\Enums\OrderStatus::Pending)
                                        <a href="{{ route('checkout.show', $order) }}" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[13.5px] font-semibold no-underline {{ $focus }}">{{ __('Complete payment') }}</a>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="card-lift rounded-[24px] p-10 text-center">
                            <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="receipt" class="h-6 w-6" /></span>
                            <p class="mt-3 text-[14px] text-ink2">{{ __('No orders yet.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-layouts.learner>
