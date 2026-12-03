<x-layouts.learner :title="__('Account & invoices')">
    @php($selectClass = 'min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:py-10">
        <h1 class="text-[28px] font-semibold leading-tight">{{ __('Account & invoices') }}</h1>

        <div class="mt-6 grid gap-8 lg:grid-cols-5">
            <form method="POST" action="{{ route('account.update') }}" class="space-y-4 rounded-[20px] border border-line bg-card p-6 lg:col-span-2">
                @csrf @method('PUT')
                <h2 class="text-[17px] font-semibold">{{ __('Profile') }}</h2>
                <x-ui.text-field name="name" :label="__('Full name')" :value="old('name', $user->name)" required />
                <x-ui.text-field name="phone" type="tel" :label="__('Phone')" :value="old('phone', $user->phone)" />
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5"><label for="locale" class="text-[14px] font-semibold">{{ __('Language') }}</label>
                        <select id="locale" name="locale" class="{{ $selectClass }}"><option value="en" @selected($user->locale === 'en')>English</option><option value="ar" @selected($user->locale === 'ar')>العربية</option></select>
                    </div>
                    <div class="flex flex-col gap-1.5"><label for="timezone" class="text-[14px] font-semibold">{{ __('Time zone') }}</label>
                        <select id="timezone" name="timezone" class="{{ $selectClass }}">
                            @foreach (['Asia/Riyadh', 'Asia/Dubai', 'Asia/Karachi', 'Asia/Kolkata', 'Asia/Jakarta', 'Africa/Cairo', 'Africa/Lagos', 'Europe/London', 'America/New_York'] as $tz)
                                <option value="{{ $tz }}" @selected($user->timezone === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-col gap-1.5"><label for="learner_type" class="text-[14px] font-semibold">{{ __('I am learning as') }}</label>
                    <select id="learner_type" name="learner_type" class="{{ $selectClass }}">
                        @foreach (\App\Enums\LearnerType::cases() as $type)
                            <option value="{{ $type->value }}" @selected($user->studentProfile?->learner_type === $type)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1.5"><label for="preferred_track_id" class="text-[14px] font-semibold">{{ __('Preferred track') }}</label>
                    <select id="preferred_track_id" name="preferred_track_id" class="{{ $selectClass }}">
                        @foreach ($tracks as $track)<option value="{{ $track->id }}" @selected($user->studentProfile?->preferred_track_id === $track->id)>{{ $track->tr('name') }}</option>@endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1.5"><label for="dialect_id" class="text-[14px] font-semibold">{{ __('Preferred accent') }}</label>
                    <select id="dialect_id" name="dialect_id" class="{{ $selectClass }}" aria-describedby="dialect-help">
                        <option value="">{{ __('Any accent') }}</option>
                        @foreach ($dialects as $dialect)<option value="{{ $dialect->id }}" @selected($user->studentProfile?->dialect_id === $dialect->id)>{{ $dialect->tr('name') }}</option>@endforeach
                    </select>
                    <p id="dialect-help" class="text-[13.5px] leading-snug text-ink2">{{ __('We’ll point you to courses taught in your accent.') }}</p>
                </div>
                <div>
                    <input type="hidden" name="show_on_leaderboard" value="0">
                    <x-ui.settings-row :label="__('Show me on the leaderboard')" :sublabel="__('Others only see your first name and last initial.')" icon="trophy" tone="gold">
                        <x-slot:trailing><x-ui.switch name="show_on_leaderboard" value="1" :label="__('Show me on the leaderboard')" :checked="$user->studentProfile?->show_on_leaderboard ?? true" /></x-slot:trailing>
                    </x-ui.settings-row>
                </div>
                <h2 class="pt-2 text-[17px] font-semibold">{{ __('Learning settings') }}</h2>
                <x-ui.text-field name="daily_goal" type="number" min="1" max="20" inputmode="numeric" :label="__('Daily goal')" :helper="__('Phrases to practise each day.')" :value="old('daily_goal', $user->studentProfile?->daily_goal ?? 3)" />
                <div>
                    <input type="hidden" name="quiet_mode" value="0">
                    <x-ui.settings-row :label="__('Quiet mode')" :sublabel="__('No confetti, praise or streak reminders.')" icon="bell">
                        <x-slot:trailing><x-ui.switch name="quiet_mode" value="1" :label="__('Quiet mode')" :checked="(bool) old('quiet_mode', $user->studentProfile?->quiet_mode ?? false)" /></x-slot:trailing>
                    </x-ui.settings-row>
                </div>
                <div>
                    <input type="hidden" name="grace_days_enabled" value="0">
                    <x-ui.settings-row :label="__('Grace days')" :sublabel="__('Keep your streak safe on a missed day. Used automatically.')" icon="flame">
                        <x-slot:trailing><x-ui.switch name="grace_days_enabled" value="1" :label="__('Grace days')" :checked="(bool) old('grace_days_enabled', $user->studentProfile?->grace_days_enabled ?? true)" /></x-slot:trailing>
                    </x-ui.settings-row>
                </div>
                <div class="flex flex-col gap-1.5"><label for="teacher_gender_preference" class="text-[14px] font-semibold">{{ __('Teacher preference') }}</label>
                    <select id="teacher_gender_preference" name="teacher_gender_preference" class="{{ $selectClass }}" aria-describedby="teacher-pref-help">
                        @foreach (['any' => __('No preference'), 'women' => __('Women teachers'), 'men' => __('Men teachers')] as $value => $label)
                            <option value="{{ $value }}" @selected(old('teacher_gender_preference', $user->studentProfile?->teacher_gender_preference ?? 'any') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p id="teacher-pref-help" class="text-[13.5px] leading-snug text-ink2">{{ __('Only you can see this.') }}</p>
                </div>
                <x-ui.text-field name="company_name" :label="__('Company (for invoices)')" :value="old('company_name', $user->studentProfile?->company_name)" />
                <x-ui.text-field name="vat_number" :label="__('Company VAT number')" :value="old('vat_number', $user->studentProfile?->vat_number)" dir="ltr" />
                @if ($errors->any())<p class="flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ $errors->first() }}</p>@endif
                <x-ui.button type="submit" full>{{ __('Save changes') }}</x-ui.button>
            </form>

            <section class="min-w-0 lg:col-span-3" aria-labelledby="orders-heading">
                <h2 id="orders-heading" class="text-[20px] font-semibold">{{ __('Orders & invoices') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($orders as $order)
                        <x-ui.card>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <x-ui.chip :tone="$order->course->track->isQuran() ? 'em' : 'teal'">{{ $order->course->track->tr('name') }}</x-ui.chip>
                                    <p class="mt-2 font-semibold">{{ $order->course->tr('title') }}</p>
                                    <p class="text-[13px] text-ink2">{{ $order->number }} · {{ $order->created_at->translatedFormat('j M Y') }}</p>
                                </div>
                                <div class="text-end">
                                    <p class="font-semibold tabular-nums"><x-money :amount="$order->total" /></p>
                                    <x-ui.chip class="mt-1" :icon="$order->isPaid() ? 'check' : null" :tone="$order->isPaid() ? 'ok' : ($order->status === \App\Enums\OrderStatus::Pending ? 'gold' : 'dim')">{{ $order->status->label() }}</x-ui.chip>
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                                @foreach ($order->invoices as $invoice)
                                    <x-ui.button variant="quiet" size="sm" icon="download" :href="route('invoices.download', $invoice)">{{ $invoice->isCreditNote() ? __('Credit note') : __('Invoice') }} {{ $invoice->number }}</x-ui.button>
                                @endforeach
                                @if ($order->status === \App\Enums\OrderStatus::Pending)
                                    <x-ui.button size="sm" :href="route('checkout.show', $order)">{{ __('Complete payment') }}</x-ui.button>
                                @endif
                            </div>
                        </x-ui.card>
                    @empty
                        <x-ui.card class="p-8 text-center text-[14px] text-ink2">{{ __('No orders yet.') }}</x-ui.card>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.learner>
