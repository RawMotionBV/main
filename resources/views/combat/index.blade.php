<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Combat') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Tactical encounters') }}</h1>
                <p class="font-mono text-xs text-gc-cyan/80 mt-1">
                    {{ __('Fleet power :power · :count hulls combat-ready', ['power' => $fleetPower, 'count' => $combatReadyCount]) }}
                </p>
                @if ($combatCooldownUntil && $combatCooldownUntil->isFuture())
                    <p class="mt-2 inline-flex gc-badge gc-badge--cooldown">
                        {{ __('Weapons cooling until :time UTC', ['time' => $combatCooldownUntil->format('H:i')]) }}
                    </p>
                @else
                    <p class="mt-2 inline-flex gc-badge gc-badge--ready">{{ __('Weapons free') }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage">
        <div class="gc-desktop-subpage-layout">
            <div class="gc-desktop-subpage-main space-y-4">
                @if ($lastRun)
                    <section class="gc-panel gc-panel-body">
                        <h2 class="gc-section-title">{{ __('Last engagement') }}</h2>
                        <p class="font-mono text-sm text-gc-text">{{ $lastRun->encounter?->title }}</p>
                        <p class="font-mono text-xs text-gc-muted mt-1 leading-relaxed">{{ $lastRun->summary }}</p>
                        <p @class([
                            'font-mono text-[10px] mt-2 inline-flex gc-badge capitalize',
                            'gc-badge--ready' => $lastRun->outcome->value === 'victory',
                            'gc-badge--cooldown' => $lastRun->outcome->value === 'narrow_escape',
                            'gc-badge--danger' => $lastRun->outcome->value === 'defeat',
                        ])>{{ $lastRun->outcome->value }}</p>
                    </section>
                @endif

                @if ($encounters->isEmpty())
                    <x-empty-state
                        :title="__('No hostiles on scope')"
                        :body="__('The encounter roster is clear. Patrol again after command updates the threat board.')"
                        icon="⚔"
                    />
                @else
                    <ul class="gc-card-grid gc-card-grid--three">
                        @foreach ($encounters as $encounter)
                            @php
                                $canEngage = $combatReadyCount > 0
                                    && ($combatCooldownUntil === null || $combatCooldownUntil->isPast());
                            @endphp
                            <x-encounter-card :encounter="$encounter" :can-engage="$canEngage" />
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-command-desktop-context-rail :title="__('Combat')" />
        </div>
    </div>
</x-commander-layout>
