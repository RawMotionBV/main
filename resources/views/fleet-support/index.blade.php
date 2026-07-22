<x-commander-layout>
    @php($view = $supportView)

    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Alliance defense') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Support & interception') }}</h1>
                <p class="text-xs text-gc-muted mt-1">{{ $planet->name }} · {{ __('Reinforce allies or intercept hostile strikes') }}</p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-5 pb-24">
        @if (session('status'))
            <p class="gc-panel gc-panel-compact text-sm text-gc-success">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="gc-panel gc-panel-compact text-sm text-gc-warning">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif
        @if ($previewError)<p class="gc-panel gc-panel-compact text-sm text-gc-warning">{{ $previewError }}</p>@endif

        @if ($view['active_missions'] !== [])
            <section class="gc-panel gc-panel-compact">
                <p class="gc-label-tactical mb-2">{{ __('Your support missions') }}</p>
                <ul class="space-y-2 text-sm">
                    @foreach ($view['active_missions'] as $m)
                        <li class="border border-gc-border rounded-lg px-3 py-2">
                            <span class="font-tactical text-gc-accent">{{ $m['type_label'] }}</span>
                            · {{ $m['status_label'] }} · {{ $m['target'] }}
                            @if ($m['arrives_label'])<span class="text-gc-muted text-[11px]">· ETA {{ $m['arrives_label'] }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="flex gap-2">
            <a href="{{ route('planets.fleet-support', ['planet' => $planet, 'mode' => 'reinforcement']) }}"
               @class(['gc-btn text-xs', 'gc-btn--primary' => $mode === 'reinforcement', 'gc-btn--ghost' => $mode !== 'reinforcement'])>{{ __('Reinforcement') }}</a>
            <a href="{{ route('planets.fleet-support', ['planet' => $planet, 'mode' => 'interception']) }}"
               @class(['gc-btn text-xs', 'gc-btn--primary' => $mode === 'interception', 'gc-btn--ghost' => $mode !== 'interception'])>{{ __('Interception') }}</a>
        </div>

        <form method="GET" action="{{ route('planets.fleet-support', $planet) }}" class="space-y-4">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <section class="gc-panel gc-panel-compact">
                <p class="gc-label-tactical">{{ __('Fleet') }}</p>
                <ul class="space-y-2 mt-2">
                    @foreach ($view['fleets'] as $fleet)
                        <li>
                            <label @class(['block border rounded-lg px-3 py-2', 'opacity-50' => ! $fleet['can_support'], 'border-gc-accent/40' => $selectedFleetId === $fleet['id']])>
                                <input type="radio" name="fleet_id" value="{{ $fleet['id'] }}" @disabled(! $fleet['can_support']) @checked($selectedFleetId === $fleet['id'])>
                                <span class="font-tactical text-sm">{{ $fleet['name'] }}</span>
                                <span class="text-[11px] text-gc-muted"> · {{ __('Power :p', ['p' => number_format($fleet['support_power'])]) }}</span>
                                @if ($fleet['blocked_reason'])<p class="text-gc-warning text-[11px]">{{ $fleet['blocked_reason'] }}</p>@endif
                            </label>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($mode === 'reinforcement')
                <section class="gc-panel gc-panel-compact">
                    <p class="gc-label-tactical">{{ __('Allied world') }}</p>
                    <ul class="space-y-2 mt-2 max-h-56 overflow-y-auto">
                        @foreach ($view['reinforcement_targets'] as $t)
                            @php($key = $t['user_id'].':'.$t['planet_id'])
                            <li>
                                <label @class(['block border rounded-lg px-3 py-2', 'opacity-50' => ! $t['can_support']])>
                                    <input type="radio" name="target_key" value="{{ $key }}" @disabled(! $t['can_support']) @checked($selectedTargetKey === $key)>
                                    {{ $t['planet_name'] }} — {{ $t['commander_name'] }}
                                    @if ($t['blocked_reason'])<p class="text-[11px] text-gc-warning">{{ $t['blocked_reason'] }}</p>@endif
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @else
                <section class="gc-panel gc-panel-compact">
                    <p class="gc-label-tactical">{{ __('Incoming strike (allied target)') }}</p>
                    <ul class="space-y-2 mt-2">
                        @forelse ($view['interception_targets'] as $t)
                            <li>
                                <label @class(['block border rounded-lg px-3 py-2', 'opacity-50' => ! $t['can_intercept']])>
                                    <input type="radio" name="fleet_strike_id" value="{{ $t['fleet_strike_id'] }}" @disabled(! $t['can_intercept']) @checked($selectedStrikeId === $t['fleet_strike_id'])>
                                    #{{ $t['fleet_strike_id'] }} · {{ $t['attacker_name'] }} → {{ $t['target_planet_name'] }}
                                    <p class="text-[11px] text-gc-muted">{{ $t['strike_status'] }} · window {{ $t['defense_deadline_label'] ?? '—' }}</p>
                                    @if ($t['blocked_reason'])<p class="text-[11px] text-gc-warning">{{ $t['blocked_reason'] }}</p>@endif
                                </label>
                            </li>
                        @empty
                            <p class="text-sm text-gc-muted">{{ __('No interceptable strikes against allies right now.') }}</p>
                        @endforelse
                    </ul>
                </section>
            @endif

            <button type="submit" class="gc-btn gc-btn--primary text-sm">{{ __('Preview mission') }}</button>
        </form>

        @if ($preview)
            <section class="gc-panel gc-panel-compact border-gc-cyan/20">
                <h2 class="font-tactical text-lg mb-2">{{ __('Mission summary') }}</h2>
                <p class="text-sm">{{ $preview['fleet_name'] }} → {{ $preview['target_planet_name'] }} ({{ $preview['beneficiary_name'] ?? '' }})</p>
                <p class="text-[11px] text-gc-muted mt-1">{{ $preview['travel_label'] }} · arrives {{ $preview['arrives_label'] }}</p>
                <p class="text-xs mt-2">{{ $preview['outcome_hint'] }}</p>
                <form method="POST" action="{{ $mode === 'interception' ? route('planets.fleet-support.interception', $planet) : route('planets.fleet-support.reinforcement', $planet) }}" class="mt-4 space-y-2">
                    @csrf
                    <input type="hidden" name="fleet_id" value="{{ $preview['fleet_id'] }}">
                    @if ($mode === 'interception')
                        <input type="hidden" name="fleet_strike_id" value="{{ $preview['fleet_strike_id'] }}">
                    @else
                        <input type="hidden" name="target_key" value="{{ $selectedTargetKey }}">
                    @endif
                    <label class="flex gap-2 text-sm"><input type="checkbox" name="confirm_launch" value="1" required> {{ __('I confirm this support mission.') }}</label>
                    <button type="submit" class="gc-btn gc-btn--primary">{{ __('Launch mission') }}</button>
                </form>
            </section>
        @endif
    </div>
</x-commander-layout>
