<x-layouts.app :title="__('Parent sign-up')">
    <div class="mx-auto max-w-md px-4 py-10">
        <h1 class="text-center text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Parent sign-up') }}</h1>
        <p class="mt-1 text-center text-[15px] text-ink2">{{ __('Create your account first, then add your child.') }}</p>
        <form method="POST" action="{{ route('register.parent') }}" class="mt-8">
            @csrf
            <x-ui.card class="space-y-4 p-6">
                <x-ui.text-field name="name" :label="__('Full name')" :value="old('name')" :error="$errors->first('name')" required autocomplete="name" />
                <x-ui.text-field name="email" type="email" :label="__('Email')" :value="old('email')" :error="$errors->first('email')" required autocomplete="email" />
                <x-ui.text-field name="password" type="password" :label="__('Password')" :error="$errors->first('password')" required autocomplete="new-password" />
                <x-ui.text-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
                <x-ui.button type="submit" size="lg" press full>{{ __('Create parent account') }}</x-ui.button>
            </x-ui.card>
        </form>
    </div>
</x-layouts.app>
