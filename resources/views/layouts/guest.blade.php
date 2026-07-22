<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <x-gc-favicon />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|rajdhani:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="gc-body min-h-screen flex flex-col">
        <x-public-header />

        <main class="flex-1 flex flex-col items-center justify-center px-4 py-10 sm:py-14">
            <a href="{{ route('marketing.home') }}" class="mb-6 flex items-center gap-2 font-tactical text-lg font-semibold tracking-wide text-gc-text hover:text-gc-accent transition-colors">
                <x-application-logo class="h-10 w-10 shrink-0 text-gc-accent" />
                <span>{{ config('app.name') }}</span>
            </a>

            <div class="gc-panel gc-panel-hud w-full sm:max-w-md p-6 sm:p-8">
                {{ $slot }}
            </div>
        </main>

        <x-public-footer />
    </body>
</html>
