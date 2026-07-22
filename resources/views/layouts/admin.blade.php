<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ __('Admin') }} · {{ config('app.name', 'Galactic Commander') }}</title>
        <x-gc-favicon />
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|rajdhani:500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="gc-body font-sans antialiased min-h-full">
        <div class="gc-admin-shell min-h-screen flex flex-col lg:flex-row">
            @include('admin.partials.sidebar')

            <div class="flex-1 min-w-0 flex flex-col">
                @isset($header)
                    {{ $header }}
                @endisset

                <main class="gc-admin-main flex-1 px-4 lg:px-8 py-6 max-w-6xl w-full">
                    @if (session('status'))
                        <div class="mb-4 rounded-gc border border-gc-success/40 bg-gc-success/10 px-4 py-3 text-sm text-gc-success" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 rounded-gc border border-gc-danger/40 bg-gc-danger/10 px-4 py-3 text-sm text-gc-danger" role="alert">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
