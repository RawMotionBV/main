<x-commander-layout>
    @php($view = $attackView)

    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Combat operations') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Fleet strike') }}</h1>
                <p class="text-xs text-gc-muted mt-1">
                    {{ $planet->name }}
                    · {{ __('Select a fleet, designate a target, confirm launch') }}
                </p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-5 pb-24">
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
        @if ($previewError)
            <p class="gc-panel gc-panel-compact text-sm text-gc-warning">{{ $previewError }}</p>
        @endif

        @if ($view['active_strikes'] !== [])
            <section class="gc-panel gc-panel-compact">
                <p class="gc-label-tactical mb-2">{{ __('Active operations') }}</p>
                <ul class="space-y-2">
                    @foreach ($view['active_strikes'] as $strike)
                        <li class="border border-gc-border rounded-lg px-3 py-2 flex flex-wrap justify-between gap-2 items-center">
                            <div>
                                <p class="font-tactical text-sm text-gc-text">{{ $strike['fleet_name'] }} → {{ $strike['target_label'] }}</p>
                                <p class="font-mono text-[11px] text-gc-muted">
                                    {{ $strike['status_label'] }}
                                    @if ($strike['arrives_label'])
                                        · {{ __('ETA :time', ['time' => $strike['arrives_label']]) }}
                                    @endif
                                </p>
                            </div>
                            @if ($strike['battle_id'])
                                <a href="{{ route('war.show', $strike['battle_id']) }}" class="gc-btn gc-btn--ghost text-xs">{{ __('Open battle') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <form method="GET" action="{{ route('planets.attack', $planet) }}" class="space-y-5" id="attack-plan-form">
            <section class="gc-panel gc-panel-compact">
                <header class="mb-3">
                    <p class="gc-label-tactical">{{ __('Step 1') }}</p>
                    <h2 class="font-tactical text-base text-gc-text">{{ __('Strike fleet') }}</h2>
                    <p class="text-[11px] text-gc-muted mt-1">{{ __('One fleet per strike (multi-fleet offensives planned).') }}</p>
                </header>

                @if ($view['fleets'] === [])
                    <p class="text-sm text-gc-muted">{{ __('No fleets at this world. Create one under Fleet management and assign hulls.') }}</p>
                    <a href="{{ route('planets.fleets', $planet) }}" class="gc-btn gc-btn--primary text-xs mt-3 inline-block">{{ __('Fleet management') }}</a>
                @else
                    <ul class="space-y-2">
                        @foreach ($view['fleets'] as $fleet)
                            <li>
                                <label @class([
                                    'block border rounded-lg px-3 py-3 cursor-pointer transition-colors',
                                    'border-gc-accent/50 bg-gc-accent/5' => $selectedFleetId === $fleet['id'],
                                    'border-gc-border opacity-60 cursor-not-allowed' => ! $fleet['can_attack'],
                                    'border-gc-border hover:border-gc-accent/30' => $fleet['can_attack'] && $selectedFleetId !== $fleet['id'],
                                ])>
                                    <div class="flex gap-3 items-start">
                                        <input type="radio" name="fleet_id" value="{{ $fleet['id'] }}"
                                               class="mt-1"
                                               @disabled(! $fleet['can_attack'])
                                               @checked($selectedFleetId === $fleet['id'])>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-tactical text-sm text-gc-accent">{{ $fleet['name'] }}</p>
                                            <p class="text-[11px] text-gc-muted">{{ $fleet['role_label'] }}</p>
                                            <p class="font-mono text-[11px] text-gc-text mt-1">
                                                {{ __(':ships hulls · :idle ready · power :pwr · speed :spd', [
                                                    'ships' => $fleet['ship_count'],
                                                    'idle' => $fleet['idle_count'],
                                                    'pwr' => number_format($fleet['attack_power']),
                                                    'spd' => $fleet['avg_speed'],
                                                ]) }}
                                            </p>
                                            @if ($fleet['blocked_reason'])
                                                <p class="text-[11px] text-gc-warning mt-1">{{ $fleet['blocked_reason'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="gc-panel gc-panel-compact">
                <header class="mb-3">
                    <p class="gc-label-tactical">{{ __('Step 2') }}</p>
                    <h2 class="font-tactical text-base text-gc-text">{{ __('Target') }}</h2>
                    <p class="text-[11px] text-gc-muted mt-1">{{ __('Enemy colonies in this season. Allies and your worlds are blocked.') }}</p>
                </header>

                @php($validTargets = collect($view['targets'])->where('can_attack', true))
                @if ($validTargets->isEmpty())
                    <p class="text-sm text-gc-muted">{{ __('No valid targets — need another commander on a different world this season.') }}</p>
                @else
                    <ul class="space-y-2 max-h-64 overflow-y-auto">
                        @foreach ($view['targets'] as $target)
                            @php($targetKey = $target['user_id'].':'.$target['planet_id'])
                            <li>
                                <label @class([
                                    'block border rounded-lg px-3 py-2',
                                    'border-gc-border opacity-50 cursor-not-allowed' => ! $target['can_attack'],
                                    'border-gc-accent/50 bg-gc-accent/5' => $target['can_attack'] && $selectedTargetKey === $targetKey,
                                    'border-gc-border cursor-pointer hover:border-gc-accent/30' => $target['can_attack'] && $selectedTargetKey !== $targetKey,
                                ])>
                                    <div class="flex gap-3 items-center">
                                        <input type="radio" name="target_key" value="{{ $targetKey }}"
                                               @disabled(! $target['can_attack'])
                                               @checked($selectedTargetKey === $targetKey)>
                                        <div>
                                            <p class="font-tactical text-sm text-gc-text">{{ $target['planet_name'] }}</p>
                                            <p class="font-mono text-[11px] text-gc-muted">{{ $target['commander_name'] }}</p>
                                            @if ($target['blocked_reason'])
                                                <p class="text-[11px] text-gc-warning">{{ $target['blocked_reason'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <p class="text-[10px] text-gc-muted mt-2 font-mono">{{ __('Blocked targets shown dimmed for transparency.') }}</p>
                @endif
            </section>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="gc-btn gc-btn--primary text-sm">{{ __('Preview strike') }}</button>
                <a href="{{ route('planets.fleets', $planet) }}" class="gc-btn gc-btn--ghost text-sm">{{ __('Fleets') }}</a>
            </div>
        </form>

        @if ($preview)
            <section class="gc-panel gc-panel-compact border-gc-warning/30">
                <p class="gc-label-tactical mb-2">{{ __('Step 3 — Confirm') }}</p>
                <h2 class="font-tactical text-lg text-gc-text mb-3">{{ __('Strike summary') }}</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm font-mono">
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Fleet') }}</dt><dd class="text-gc-text">{{ $preview['fleet_name'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Origin') }}</dt><dd class="text-gc-text">{{ $preview['origin_planet_name'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Target') }}</dt><dd class="text-gc-text">{{ $preview['target_commander'] }} @ {{ $preview['target_planet_name'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Hull count') }}</dt><dd class="text-gc-text">{{ $preview['ship_count'] }} · {{ __('Power :p', ['p' => number_format($preview['attack_power'])]) }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Travel') }}</dt><dd class="text-gc-text">{{ $preview['travel_label'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Departure') }}</dt><dd class="text-gc-text">{{ $preview['departs_label'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Arrival') }}</dt><dd class="text-gc-text">{{ $preview['arrives_label'] }}</dd></div>
                    <div><dt class="text-gc-muted text-[11px] uppercase">{{ __('Est. return') }}</dt><dd class="text-gc-text">{{ $preview['returns_label'] }}</dd></div>
                </dl>
                <p class="text-xs text-gc-muted mt-3">{{ $preview['outcome_hint'] }}</p>

                <form method="POST" action="{{ route('planets.attack.store', $planet) }}" class="mt-4 space-y-3 border-t border-gc-border pt-4">
                    @csrf
                    <input type="hidden" name="fleet_id" value="{{ $preview['fleet_id'] }}">
                    <input type="hidden" name="target_key" value="{{ $selectedTargetKey }}">
                    <label class="flex items-start gap-2 text-sm text-gc-text cursor-pointer">
                        <input type="checkbox" name="confirm_launch" value="1" required class="mt-0.5">
                        <span>{{ __('I confirm this strike. Deployed hulls cannot be reused until the operation completes.') }}</span>
                    </label>
                    <button type="submit" class="gc-btn gc-btn--primary w-full sm:w-auto">{{ __('Launch strike') }}</button>
                </form>
            </section>
        @endif
    </div>
</x-commander-layout>
