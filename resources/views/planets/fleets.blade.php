<x-commander-layout>
    @php($view = $fleetView)
    @php($planet = $view['planet'])

    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Fleet command') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Fleet management') }}</h1>
                <p class="text-xs text-gc-muted mt-1">
                    {{ $planet->name }}
                    · {{ __(':hangar in hangar', ['hangar' => $view['hangar_total']]) }}
                    · {{ __(':fleets fleets', ['fleets' => count($view['fleets'])]) }}
                </p>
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

        <section class="gc-panel gc-panel-compact gc-fleet-hangar">
            <header class="flex flex-wrap justify-between gap-2 items-start mb-3">
                <div>
                    <p class="gc-label-tactical">{{ __('Planetary hangar') }}</p>
                    <h2 class="font-tactical text-base text-gc-text">{{ __('Reserve — unassigned hulls') }}</h2>
                    <p class="text-[11px] text-gc-muted mt-1">{{ __('New production arrives here. Assign idle hulls to a fleet below.') }}</p>
                </div>
                <a href="{{ route('planets.shipyard', $planet) }}" class="gc-btn gc-btn--ghost text-xs">{{ __('Shipyard') }}</a>
            </header>

            @if ($view['hangar'] === [])
                <p class="text-sm text-gc-muted">{{ __('Hangar is empty at this world.') }}</p>
            @else
                <ul class="space-y-2">
                    @foreach ($view['hangar'] as $stack)
                        <li class="border border-gc-border rounded-lg px-3 py-2 flex flex-wrap justify-between gap-2 items-center">
                            <div>
                                <p class="font-tactical text-sm text-gc-accent">{{ $stack['ship_class'] }}</p>
                                <p class="font-mono text-[11px] text-gc-muted">
                                    {{ __(':total hulls · :ready ready to assign', ['total' => $stack['count'], 'ready' => $stack['assignable']]) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="gc-panel gc-panel-compact">
            <p class="gc-section-subtitle mb-3">{{ __('Create fleet') }}</p>
            <form method="POST" action="{{ route('planets.fleets.store', $planet) }}" class="flex flex-wrap gap-2 items-end">
                @csrf
                <label class="text-xs text-gc-muted flex-1 min-w-[140px]">
                    {{ __('Name') }}
                    <input type="text" name="name" class="gc-input w-full mt-1" maxlength="120" required placeholder="{{ __('Alpha strike group') }}">
                </label>
                <label class="text-xs text-gc-muted">
                    {{ __('Intent') }}
                    <select name="intended_role" class="gc-input mt-1">
                        @foreach ($roleOptions as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="gc-btn gc-btn--primary text-xs">{{ __('Create') }}</button>
            </form>
        </section>

        @forelse ($view['fleets'] as $fleet)
            <section class="gc-panel gc-panel-compact gc-fleet-card border-gc-accent/20">
                <header class="flex flex-wrap justify-between gap-2 items-start mb-3">
                    <div>
                        <p class="gc-label-tactical">{{ $fleet['intended_role_label'] }}</p>
                        <h2 class="font-tactical text-lg text-gc-text">{{ $fleet['name'] }}</h2>
                        <p class="font-mono text-[11px] text-gc-muted">{{ __(':n ships assigned', ['n' => $fleet['ship_count']]) }}</p>
                    </div>
                    <form method="POST" action="{{ route('planets.fleets.rename', [$planet, $fleet['id']]) }}" class="flex gap-1 items-end">
                        @csrf
                        @method('PATCH')
                        <label class="text-[10px] text-gc-muted">
                            {{ __('Rename') }}
                            <input type="text" name="name" value="{{ $fleet['name'] }}" class="gc-input w-32 text-xs mt-0.5" maxlength="120">
                        </label>
                        <button type="submit" class="gc-btn gc-btn--ghost text-xs">{{ __('Save') }}</button>
                    </form>
                </header>

                @if ($fleet['composition'] === [])
                    <p class="text-sm text-gc-muted mb-3">{{ __('No ships assigned yet.') }}</p>
                @else
                    <ul class="space-y-2 mb-4">
                        @foreach ($fleet['composition'] as $stack)
                            <li class="border border-gc-border/80 rounded p-2">
                                <div class="flex flex-wrap justify-between gap-2 items-center">
                                    <div>
                                        <p class="font-tactical text-sm">{{ $stack['ship_class'] }}</p>
                                        <p class="text-[10px] text-gc-muted font-mono">{{ __(':n total · :idle idle', ['n' => $stack['count'], 'idle' => $stack['idle']]) }}</p>
                                    </div>
                                    @if ($stack['idle'] > 0)
                                        <form method="POST" action="{{ route('planets.fleets.release', [$planet, $fleet['id']]) }}" class="flex items-end gap-1">
                                            @csrf
                                            <input type="hidden" name="ship_class" value="{{ $stack['ship_class'] }}">
                                            <label class="text-[10px] text-gc-muted">
                                                {{ __('Release') }}
                                                <input type="number" name="quantity" value="1" min="1" max="{{ $stack['idle'] }}" class="gc-input w-14 ml-1">
                                            </label>
                                            <button type="submit" class="text-xs text-gc-warning hover:underline">{{ __('To hangar') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($view['hangar'] !== [])
                    <p class="gc-section-subtitle mb-2">{{ __('Assign from hangar') }}</p>
                    <ul class="space-y-2">
                        @foreach ($view['hangar'] as $stack)
                            @if ($stack['assignable'] > 0)
                                <li>
                                    <form method="POST" action="{{ route('planets.fleets.assign', [$planet, $fleet['id']]) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <input type="hidden" name="ship_class" value="{{ $stack['ship_class'] }}">
                                        <span class="font-mono text-xs text-gc-secondary flex-1">{{ $stack['ship_class'] }} ({{ $stack['assignable'] }} {{ __('ready') }})</span>
                                        <label class="text-[10px] text-gc-muted">
                                            {{ __('Qty') }}
                                            <input type="number" name="quantity" value="1" min="1" max="{{ $stack['assignable'] }}" class="gc-input w-16 ml-1">
                                        </label>
                                        <button type="submit" class="gc-btn gc-btn--primary text-xs">{{ __('Assign') }}</button>
                                    </form>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </section>
        @empty
            <p class="gc-panel gc-panel-compact text-sm text-gc-muted">{{ __('Create a fleet to organize hangar hulls for future operations.') }}</p>
        @endforelse
    </div>
</x-commander-layout>
