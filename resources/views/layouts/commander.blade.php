<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f1318">

        <title>{{ config('app.name', 'Galactic Commander') }}</title>

        <x-gc-favicon />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|rajdhani:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="gc-body font-sans antialiased min-h-full">
        <div class="gc-shell min-h-screen flex flex-col lg:flex-row">
            @auth
                <x-commander-sidebar class="hidden lg:flex" />
            @endauth

            <div class="gc-shell-main flex flex-col flex-1 min-w-0">
                @auth
                    <x-commander-hud-stack :telemetry="$commanderResourceTelemetry ?? []" />
                @endauth

                @auth
                    <div class="gc-help-anchor">
                        <div class="gc-page-wrap flex justify-end pt-2 pointer-events-none lg:max-w-none">
                            <a
                                href="{{ route('changelog') }}"
                                @class([
                                    'gc-help-btn pointer-events-auto',
                                    'gc-help-btn--active' => request()->routeIs('changelog*'),
                                ])
                                aria-label="{{ __('What\'s new — changelog') }}"
                                title="{{ __('What\'s new') }}"
                            >?</a>
                        </div>
                    </div>
                @endauth

                @isset($header)
                    {{ $header }}
                @endisset

                <x-combat-urgent-banner />

                <main class="gc-main">
                    <x-commander-flash />
                    {{ $slot }}
                </main>

                <footer class="gc-mobile-footer fixed bottom-[56px] inset-x-0 z-10 pointer-events-none lg:hidden">
                    <div class="gc-mobile-footer-bar">
                        <span class="truncate max-w-[45%]">{{ Auth::user()->name }}</span>
                        <span class="pointer-events-auto flex gap-3 items-center">
                            @if (Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="text-amber-400/90 hover:text-amber-300">{{ __('Admin') }}</a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="hover:text-gc-cyan">{{ __('Profile') }}</a>
                            <a href="{{ route('onboarding.guide') }}" class="hover:text-gc-cyan">{{ __('Training') }}</a>
                            <form method="POST" action="{{ route('logout') }}" class="inline pointer-events-auto">
                                @csrf
                                <button type="submit" class="hover:text-gc-cyan">{{ __('Out') }}</button>
                            </form>
                        </span>
                    </div>
                </footer>

                <x-commander-nav class="lg:hidden" />
            </div>
        </div>
    </body>
</html>
