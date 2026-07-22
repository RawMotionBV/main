<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Alliances') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Leaderboards') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage grid gap-6 lg:grid-cols-2">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Alliance standings') }}</h2>
            @if ($allianceLeaderboard->isEmpty())
                <p class="text-sm text-gc-muted mt-2">{{ __('No activated alliances yet.') }}</p>
            @else
                <ol class="mt-3 space-y-2 text-sm">
                    @foreach ($allianceLeaderboard as $row)
                        <li class="flex justify-between">
                            <span>#{{ $row['rank'] }} [{{ $row['alliance']->tag }}] {{ $row['alliance']->name }}</span>
                            <span class="font-mono text-gc-accent">{{ $row['points'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Commander points') }}</h2>
            @if ($playerLeaderboard->isEmpty())
                <p class="text-sm text-gc-muted mt-2">{{ __('No scores yet.') }}</p>
            @else
                <ol class="mt-3 space-y-2 text-sm">
                    @foreach ($playerLeaderboard as $row)
                        <li class="flex justify-between">
                            <span>#{{ $row['rank'] }} {{ $row['name'] }}</span>
                            <span class="font-mono text-gc-accent">{{ $row['points'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</x-commander-layout>
