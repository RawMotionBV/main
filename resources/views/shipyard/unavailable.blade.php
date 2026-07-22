<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Shipyard unavailable') }}</h1>
            </div>
        </header>
    </x-slot>
    <div class="gc-page-wrap gc-desktop-subpage">
        <p class="gc-panel gc-panel-compact text-sm text-gc-muted">
            {{ __('No planet is assigned for fleet production this season. Capture or receive a colony assignment to open the orbital shipyard.') }}
        </p>
    </div>
</x-commander-layout>
