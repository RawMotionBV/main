<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Admin database setup')])
    </x-slot>

    <div class="gc-panel gc-panel-body max-w-2xl space-y-4">
        <p class="text-gc-secondary">
            {{ __('These admin sections need database tables that are not installed yet.') }}
        </p>

        <ul class="list-disc list-inside text-sm text-gc-muted font-mono">
            @foreach ($missing as $table)
                <li>{{ $table }}</li>
            @endforeach
        </ul>

        <p class="text-gc-text text-sm">
            {{ __('On your machine, open a terminal in the project folder and run:') }}
        </p>

        <pre class="rounded border border-gc-border bg-gc-s0 p-4 text-xs text-gc-cyan overflow-x-auto">php artisan galactic:setup-admin --seed</pre>

        <p class="text-xs text-gc-muted">
            {{ __('XAMPP:') }} <span class="font-mono">C:\xampp\php\php.exe artisan galactic:setup-admin --seed</span>
        </p>

        <a href="{{ route('admin.dashboard') }}" class="gc-admin-btn inline-block">{{ __('Back to admin dashboard') }}</a>
    </div>
</x-admin-layout>
