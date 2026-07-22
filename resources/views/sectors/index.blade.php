<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Sector map') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Known space lanes') }}</h1>
                @if ($profile?->currentSector)
                    <p class="font-mono text-xs text-gc-cyan/80 mt-1">
                        {{ __('Fleet anchored: :sector', ['sector' => $profile->currentSector->name]) }}
                    </p>
                @endif
                @if ($travelCooldownUntil && $travelCooldownUntil->isFuture())
                    <p class="mt-2 inline-flex gc-badge gc-badge--cooldown">
                        {{ __('Jump drive until :time UTC', ['time' => $travelCooldownUntil->format('H:i')]) }}
                    </p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage">
        <div class="gc-desktop-subpage-layout">
            <div class="gc-desktop-subpage-main space-y-4">
                <section class="gc-panel gc-panel-compact font-mono text-xs text-gc-muted leading-relaxed">
                    {{ __('Relocate to shift mining bonuses. High-danger sectors may require a higher commander level.') }}
                </section>

                @if ($sectorRows->isEmpty())
                    <x-empty-state
                        :title="__('No sectors charted')"
                        :body="__('Run sector seeding to populate the star map.')"
                        icon="◈"
                    />
                @else
                    <ul class="gc-card-grid gc-card-grid--three">
                        @foreach ($sectorRows as $row)
                            <x-sector-map-card :row="$row" />
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-command-desktop-context-rail :title="__('Sector map')" />
        </div>
    </div>
</x-commander-layout>
