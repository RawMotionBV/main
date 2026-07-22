<x-guest-layout>
    <h1 class="gc-heading-page text-xl mb-1">{{ __('Log in') }}</h1>
    <p class="text-sm text-gc-muted mb-6">{{ __('Access your command center.') }}</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1.5 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" class="gc-checkbox" name="remember">
            <label for="remember_me" class="text-sm text-gc-secondary">{{ __('Remember me') }}</label>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between pt-2">
            @if (Route::has('password.request'))
                <a class="gc-link-underline" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="sm:ms-auto">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 text-center text-sm text-gc-muted">
        {{ __('No account yet?') }}
        <a href="{{ route('register') }}" class="text-gc-accent hover:text-gc-accent-hover font-medium">{{ __('Sign up') }}</a>
    </p>
</x-guest-layout>
