<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Planet infrastructure') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ $planet->name }}</h1>
                @if ($planet->sector)
                    <p class="font-mono text-xs text-gc-cyan/80 mt-1">{{ __('Sector: :name', ['name' => $planet->sector->name]) }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-6 pb-10">
        @if (session('status'))
            <p class="gc-badge gc-badge--ok">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="gc-panel gc-panel-compact text-sm text-red-300">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-building-construction-queue-panel :queue="$constructionQueue" :planet="$planet" />

        <x-planet-defense-panel :defense="$defense" />

        <section class="gc-panel gc-panel-compact" aria-label="{{ __('Storage capacity') }}">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                <h2 class="font-tactical text-lg text-gc-accent">{{ __('Storage capacity') }}</h2>
                @if ($siloBuilding)
                    <p class="font-mono text-[10px] uppercase tracking-wide text-gc-cyan">
                        {{ __('Resource Silo · Level :lvl', ['lvl' => $siloBuilding->level]) }}
                    </p>
                @else
                    <p class="font-mono text-[10px] uppercase tracking-wide text-gc-muted">
                        {{ __('Build a Resource Silo to expand caps') }}
                    </p>
                @endif
            </div>
            <p class="text-xs text-gc-muted mb-3">
                {{ __('Stores are per commander this round. Gains clamp at max — excess production and rewards are lost. Spending is never blocked by storage.') }}
            </p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @foreach (\App\Support\ResourceMap::keys() as $resourceKey)
                    <div class="rounded-gc border border-gc-border/70 bg-gc-s3/60 px-2.5 py-2 min-w-0">
                        <p class="font-tactical text-[9px] uppercase tracking-wider text-gc-muted truncate">
                            {{ \App\Support\ResourceMap::label($resourceKey) }}
                        </p>
                        <p class="gc-data text-sm text-gc-text">{{ number_format((int) ($storageCaps[$resourceKey] ?? 0)) }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section>
            <h2 class="font-tactical text-lg text-gc-accent mb-3">{{ __('Building slots') }}</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach ($slots as $slot)
                    @php
                        $building = $slot->building;
                        $state = $slot->state->value;
                    @endphp
                    <article @class([
                        'gc-panel gc-panel-compact min-h-[8rem] flex flex-col justify-between',
                        'opacity-50' => $state === 'locked',
                    ])>
                        <div>
                            <p class="font-mono text-[10px] uppercase text-gc-muted">{{ __('Slot :n', ['n' => $slot->slot_index + 1]) }}</p>
                            @if ($state === 'locked')
                                <p class="text-sm text-gc-muted mt-2">{{ __('Locked') }}</p>
                            @elseif ($building)
                                <p class="font-semibold text-gc-text mt-1">{{ $building->definition?->name }}</p>
                                <p class="text-xs text-gc-cyan">{{ __('Level :lvl', ['lvl' => $building->level]) }}</p>
                            @else
                                <p class="text-sm text-gc-muted mt-2">{{ __('Empty pad') }}</p>
                            @endif
                        </div>
                        <div class="mt-3 space-y-2">
                            @if ($state === 'empty')
                                <details class="text-xs">
                                    <summary class="cursor-pointer text-gc-accent">{{ __('Build…') }}</summary>
                                    <ul class="mt-2 space-y-1 max-h-40 overflow-y-auto">
                                        @foreach ($definitions as $row)
                                            @if ($row['already_built'])
                                                @continue
                                            @endif
                                            @php
                                                $availability = $row['availability'];
                                            @endphp
                                            <li @class(['opacity-60' => ! ($availability['unlocked'] ?? true)])>
                                                <form method="POST" action="{{ route('planets.buildings.construct', $planet) }}" class="flex flex-col gap-1 py-1">
                                                    @csrf
                                                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                                    <input type="hidden" name="building_definition_id" value="{{ $row['definition']->id }}">
                                                    <span class="text-gc-text flex flex-wrap items-center gap-1">
                                                        {{ $row['definition']->name }}
                                                        @if ($availability['is_defense'] ?? false)
                                                            <span class="gc-badge text-[9px]">{{ __('Defense') }}</span>
                                                            @if (! empty($availability['defense_meta']['type_label']))
                                                                <span class="font-mono text-[9px] text-gc-cyan uppercase tracking-wide">{{ $availability['defense_meta']['type_label'] }}</span>
                                                            @endif
                                                            @if (! empty($availability['defense_meta']['tier_label']))
                                                                <span class="font-mono text-[9px] text-gc-muted">{{ $availability['defense_meta']['tier_label'] }}</span>
                                                            @endif
                                                        @endif
                                                    </span>
                                                    @if (! ($availability['unlocked'] ?? true))
                                                        <span class="text-[10px] text-gc-warning">{{ $availability['locked_reason'] }}</span>
                                                    @endif
                                                    <span class="text-gc-muted font-mono">
                                                        @foreach (\App\Support\ResourceMap::nonZeroAmounts($row['level_one_cost']) as $resKey => $amt)
                                                            {{ \App\Support\ResourceMap::label($resKey) }} {{ number_format($amt) }}@if (! $loop->last) · @endif
                                                        @endforeach
                                                        · {{ \App\Support\QueueTimer::formatDuration($row['level_one_seconds']) }}
                                                    </span>
                                                    <button type="submit" @class(['gc-btn gc-btn--primary text-[10px] w-fit', 'opacity-50 cursor-not-allowed' => ! ($availability['unlocked'] ?? true)]) @disabled(! ($availability['unlocked'] ?? true))>
                                                        {{ ($constructionQueue['has_active'] ?? false) ? __('Add to queue') : __('Start build') }}
                                                    </button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @elseif ($building && $building->level < ($building->definition?->max_level ?? 1))
                                @php
                                    $upgradeLevel = $building->level + 1;
                                    $upgradeCost = app(\App\Services\Buildings\BuildingDefinitionCatalog::class)->costForLevel($building->definition, $upgradeLevel);
                                    $upgradeSec = app(\App\Services\Buildings\BuildingDefinitionCatalog::class)->buildSecondsForLevel($building->definition, $upgradeLevel);
                                @endphp
                                <p class="text-[10px] text-gc-muted font-mono">
                                    @foreach (\App\Support\ResourceMap::nonZeroAmounts($upgradeCost) as $resKey => $amt)
                                        {{ \App\Support\ResourceMap::label($resKey) }} {{ number_format($amt) }}@if (! $loop->last) · @endif
                                    @endforeach
                                    · {{ \App\Support\QueueTimer::formatDuration($upgradeSec) }}
                                </p>
                                <form method="POST" action="{{ route('planets.buildings.upgrade', $planet) }}">
                                    @csrf
                                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                    <button type="submit" class="gc-btn gc-btn--ghost text-xs w-full">
                                        {{ ($constructionQueue['has_active'] ?? false) ? __('Queue upgrade') : __('Upgrade now') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="text-xs text-gc-muted mt-2 font-mono">
                {{ __(':unlocked unlocked, :locked locked (balance defaults)', [
                    'unlocked' => $slotDefaults['unlocked'] ?? 4,
                    'locked' => $slotDefaults['locked'] ?? 2,
                ]) }}
            </p>
        </section>
    </div>
</x-commander-layout>
