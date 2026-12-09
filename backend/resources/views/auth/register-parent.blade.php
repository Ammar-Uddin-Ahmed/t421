<x-layouts.app :title="__('Parent sign-up')">
    {{-- Parent sign-up (design v5): form card beside the arch brand panel, with what happens next. --}}
    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-8 lg:grid-cols-2 lg:py-14">
        <div class="flex w-full flex-col justify-center lg:order-2">
            <div class="card-lift mx-auto w-full max-w-[520px] rounded-[32px] p-7 sm:p-10">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('For families') }}</p>
                <h1 class="mt-3 text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Parent sign-up') }}</h1>
                <p class="mt-2 text-[15.5px] text-ink2">{{ __('Create your account first, then add your child.') }}</p>

                <form method="POST" action="{{ route('register.parent') }}" class="mt-8 space-y-4">
                    @csrf
                    <x-ui.text-field name="name" :label="__('Full name')" :value="old('name')" :error="$errors->first('name')" required autocomplete="name" />
                    <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autocomplete="email" />
                    <x-ui.text-field name="password" type="password" :label="__('Password')" :error="$errors->first('password')" required autocomplete="new-password" />
                    <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
                    <button type="submit" class="btn-gold mt-2 flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2">{{ __('Create parent account') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></button>
                </form>

                <ol class="mt-8 grid gap-3 border-t border-line pt-6 text-[14px] text-ink2 sm:grid-cols-3">
                    @foreach ([__('Create your account'), __('Confirm your email'), __('Add your child and give consent')] as $i => $line)
                        <li class="flex items-center gap-2.5 sm:flex-col sm:items-start"><span class="btn-gold grid h-7 w-7 flex-none place-items-center rounded-full text-[12px] font-bold tabular-nums">{{ $i + 1 }}</span>{{ $line }}</li>
                    @endforeach
                </ol>
            </div>
            <p class="mt-6 text-center text-[14.5px] text-ink2">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">{{ __('Log in') }}</a></p>
        </div>
        <x-auth-panel class="lg:order-1 lg:min-h-[680px]" :title="__('You stay in charge')" :highlight="__('of your child\'s learning.')" :lead="__('Create a parent account, add your child with a nickname and an age range, and give consent once you have confirmed your email.')" />
    </div>
</x-layouts.app>
