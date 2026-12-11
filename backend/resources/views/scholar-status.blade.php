<x-layouts.app :title="__('Your scholar account')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $messages = [
            'unregistered' => [__('Your scholar account is waiting for the Lisan team'), __('An administrator will add your scholar details and check your identity and qualifications. When that is done, signing in takes you straight to the scholar portal.')],
            'pending' => [__('Your scholar account is being checked'), __('An administrator is checking your identity and qualifications. When the check is done, signing in takes you straight to the scholar portal, where you review content and answer questions.')],
            'rejected' => [__('Your scholar account was not approved'), __('The check of your identity or qualifications was not completed. Please contact the Lisan team if you think this is a mistake.')],
            'suspended' => [__('Your scholar account is paused'), __('An administrator has paused your scholar account. Please contact the Lisan team.')],
        ];
        [$heading, $body] = $messages[$status] ?? $messages['pending'];
    @endphp
    {{-- F-094: a scholar account that is not (or no longer) verified. Scholars are not learners, so no courses here. --}}
    <div class="mx-auto max-w-[720px] px-4 pb-24 pt-12 sm:px-8">
        <section class="card-lift rounded-[24px] p-8" data-testid="scholar-status" data-status="{{ $status }}" role="status">
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Scholar portal') }}</p>
            <h1 class="mt-2 text-[30px] font-semibold leading-tight tracking-[-0.02em]">{{ $heading }}</h1>
            <p class="mt-3 text-[16px] leading-relaxed text-ink2">{{ $body }}</p>
            <ul class="mt-6 flex flex-col gap-2 text-[15px]">
                <li class="flex items-start gap-3"><x-ui.icon name="clipboard" class="mt-0.5 h-5 w-5 flex-none text-[var(--accent-ink)]" />{{ __('Review queue: approve or send back content before learners see it.') }}</li>
                <li class="flex items-start gap-3"><x-ui.icon name="chat" class="mt-0.5 h-5 w-5 flex-none text-[var(--accent-ink)]" />{{ __('Questions: answer what learners ask a scholar.') }}</li>
                <li class="flex items-start gap-3"><x-ui.icon name="shield" class="mt-0.5 h-5 w-5 flex-none text-[var(--accent-ink)]" />{{ __('Reports: look at content learners have reported.') }}</li>
            </ul>
            <form method="POST" action="{{ route('logout') }}" class="mt-8">@csrf
                <button class="btn-outline inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Log out') }}</button>
            </form>
        </section>
    </div>
</x-layouts.app>
