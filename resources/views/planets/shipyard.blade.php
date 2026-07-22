<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Orbital shipyard') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Fleet production') }}</h1>
                <p class="text-xs text-gc-muted mt-1">{{ $planet->name }} · {{ __(':n ships in fleet', ['n' => $fleetCount]) }}</p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-5">
        @if (session('status'))
            <p class="gc-panel gc-panel-compact text-sm text-gc-success">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="gc-panel gc-panel-compact text-sm text-gc-warning">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <x-shipyard-production-queue-panel :queue="$productionQueue" :planet="$planet" />

        <section class="gc-panel gc-panel-compact">
            <header class="mb-4">
                <p class="gc-section-subtitle">{{ __('Hull blueprints') }}</p>
                <p class="text-xs text-gc-muted">{{ __('Costs and build times are charged when you queue production. Active orders keep their snapshot if balance changes later.') }}</p>
            </header>

            <ul class="space-y-3">
                @foreach ($hullOptions as $hull)
                    <li @class([
                        'border rounded-lg p-3',
                        'border-gc-border' => $hull['availability'] === 'available',
                        'border-gc-accent/40 bg-gc-accent/5' => $hull['availability'] === 'active',
                        'border-gc-border/60 opacity-90' => $hull['availability'] === 'queued',
                        'border-gc-border/40 opacity-70' => $hull['availability'] === 'locked',
                    ])>
                        <div class="flex flex-wrap justify-between gap-3 items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-tactical text-sm text-gc-accent">{{ $hull['name'] }}</p>
                                    @if ($hull['availability'] === 'active')
                                        <span class="gc-badge gc-badge--ok text-[10px]">{{ __('Building now') }}</span>
                                    @elseif ($hull['availability'] === 'queued')
                                        <span class="gc-badge gc-badge--cooldown text-[10px]">{{ __('Queued') }}</span>
                                    @elseif ($hull['availability'] === 'locked')
                                        <span class="gc-badge text-[10px]">{{ __('Locked') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gc-muted">{{ $hull['ship_class'] }}</p>
                                <p class="font-mono text-[11px] text-gc-secondary mt-2">
                                    {{ $hull['cost_label'] }} {{ __('per hull') }}
                                    · {{ __('~:time each', ['time' => $hull['build_label']]) }}
                                </p>
                                <p class="text-[10px] text-gc-muted font-mono mt-1">
                                    HP {{ $hull['stats']['health'] }}
                                    · ATK {{ $hull['stats']['attack'] }}
                                    · DEF {{ $hull['stats']['defense'] }}
                                    · SPD {{ $hull['stats']['speed'] }}
                                </p>
                            </div>

                            <form method="POST" action="{{ route('planets.shipyard.store', $planet) }}" class="flex items-end gap-2 shrink-0">
                                @csrf
                                <input type="hidden" name="ship_definition_id" value="{{ $hull['id'] }}">
                                <label class="text-xs text-gc-muted">
                                    {{ __('Qty') }}
                                    <input type="number" name="quantity" value="1" min="1" max="99" class="gc-input w-16 ml-1" @disabled(! $hull['can_enqueue'])>
                                </label>
                                <button type="submit" class="gc-btn gc-btn--primary text-xs" @disabled(! $hull['can_enqueue'])>
                                    {{ __('Queue') }}
                                </button>
                            </form>
                        </div>
                        @if ($hull['blocked_reason'])
                            <p class="text-[11px] text-gc-warning mt-2">{{ $hull['blocked_reason'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-commander-layout>
