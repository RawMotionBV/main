<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Fleet command unavailable') }}</h1>
            </div>
        </header>
    </x-slot>
    <div class="gc-page-wrap gc-desktop-subpage">
        <p class="gc-panel gc-panel-compact text-sm text-gc-muted">
            {{ __('Assign a planet this season to manage hangars and fleets.') }}
        </p>
    </div>
</x-commander-layout>
