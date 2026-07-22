<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta http-equiv="refresh" content="0;url={{ route('marketing.home') }}">
        <title>{{ config('app.name', 'Galactic Commander') }}</title>
        <x-gc-favicon />
    </head>
    <body class="gc-body">
        <p class="p-8 text-gc-secondary">
            <a href="{{ route('marketing.home') }}" class="text-gc-accent hover:text-gc-accent-hover">{{ config('app.name') }}</a>
        </p>
    </body>
</html>
