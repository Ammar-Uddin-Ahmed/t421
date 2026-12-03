<x-layouts.app :title="__('Account & invoices')">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <h1 class="text-2xl font-extrabold">{{ __('Account & invoices') }}</h1>

        <div class="mt-6 grid gap-8 lg:grid-cols-5">
            <form method="POST" action="{{ route('account.update') }}" class="card space-y-4 p-6 lg:col-span-2">
                @csrf @method('PUT')
                <h2 class="font-bold">{{ __('Profile') }}</h2>
                <div><label class="label">{{ __('Full name') }}</label><input name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
                <div><label class="label">{{ __('Phone') }}</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input" dir="ltr"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">{{ __('Language') }}</label>
                        <select name="locale" class="input"><option value="en" @selected($user->locale === 'en')>English</option><option value="ar" @selected($user->locale === 'ar')>العربية</option></select>
                    </div>
                    <div><label class="label">{{ __('Time zone') }}</label>
                        <select name="timezone" class="input">
                            @foreach (['Asia/Riyadh', 'Asia/Dubai', 'Asia/Karachi', 'Asia/Kolkata', 'Asia/Jakarta', 'Africa/Cairo', 'Africa/Lagos', 'Europe/London', 'America/New_York'] as $tz)
                                <option value="{{ $tz }}" @selected($user->timezone === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div><label class="label">{{ __('I am learning as') }}</label>
                    <select name="learner_type" class="input">
                        @foreach (\App\Enums\LearnerType::cases() as $type)
                            <option value="{{ $type->value }}" @selected($user->studentProfile?->learner_type === $type)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label">{{ __('Preferred track') }}</label>
                    <select name="preferred_track_id" class="input">
                        @foreach ($tracks as $track)<option value="{{ $track->id }}" @selected($user->studentProfile?->preferred_track_id === $track->id)>{{ $track->tr('name') }}</option>@endforeach
                    </select>
                </div>
                <div><label class="label">{{ __('Preferred accent') }}</label>
                    <select name="dialect_id" class="input">
                        <option value="">{{ __('Any accent') }}</option>
                        @foreach ($dialects as $dialect)<option value="{{ $dialect->id }}" @selected($user->studentProfile?->dialect_id === $dialect->id)>{{ $dialect->tr('name') }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted">{{ __('We’ll point you to courses taught in your accent.') }}</p>
                </div>
                <div>
                    <input type="hidden" name="show_on_leaderboard" value="0">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="show_on_leaderboard" value="1" class="mt-1 h-4 w-4" @checked($user->studentProfile?->show_on_leaderboard ?? true)>
                        <span><span class="font-semibold">{{ __('Show me on the leaderboard') }}</span><span class="block text-xs text-muted">{{ __('Others only see your first name and last initial.') }}</span></span>
                    </label>
                </div>
                <div><label class="label">{{ __('Company (for invoices)') }}</label><input name="company_name" value="{{ old('company_name', $user->studentProfile?->company_name) }}" class="input"></div>
                <div><label class="label">{{ __('Company VAT number') }}</label><input name="vat_number" value="{{ old('vat_number', $user->studentProfile?->vat_number) }}" class="input" dir="ltr"></div>
                @if ($errors->any())<p class="text-xs text-danger">{{ $errors->first() }}</p>@endif
                <button class="btn btn-primary w-full">{{ __('Save changes') }}</button>
            </form>

            <section class="lg:col-span-3">
                <h2 class="font-bold">{{ __('Orders & invoices') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($orders as $order)
                        <div class="card p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <x-track-badge :track="$order->course->track" />
                                    <p class="mt-2 font-semibold">{{ $order->course->tr('title') }}</p>
                                    <p class="text-xs text-muted">{{ $order->number }} · {{ $order->created_at->translatedFormat('j M Y') }}</p>
                                </div>
                                <div class="text-end">
                                    <p class="font-bold"><x-money :amount="$order->total" /></p>
                                    <span @class(['pill mt-1', 'bg-success/10 text-success' => $order->isPaid(), 'bg-warning/10 text-warning' => $order->status === \App\Enums\OrderStatus::Pending, 'bg-sand-100 text-muted' => ! $order->isPaid() && $order->status !== \App\Enums\OrderStatus::Pending])>{{ $order->status->label() }}</span>
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-sand-200 pt-3">
                                @foreach ($order->invoices as $invoice)
                                    <a href="{{ route('invoices.download', $invoice) }}" class="btn btn-secondary min-h-9 px-3 text-xs"><x-lisan-icon name="download" class="h-4 w-4" />{{ $invoice->isCreditNote() ? __('Credit note') : __('Invoice') }} {{ $invoice->number }}</a>
                                @endforeach
                                @if ($order->status === \App\Enums\OrderStatus::Pending)
                                    <a href="{{ route('checkout.show', $order) }}" class="btn btn-primary min-h-9 px-3 text-xs">{{ __('Complete payment') }}</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="card p-8 text-center text-sm text-muted">{{ __('No orders yet.') }}</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
