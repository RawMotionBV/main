<section class="gc-panel gc-panel-body">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="font-tactical text-lg text-gc-accent">{{ __('Planetary defense layers') }}</h2>
            <p class="text-xs text-gc-muted mt-1">{{ __('Shields absorb damage first; stations and turrets add combat power and protection.') }}</p>
        </div>
        <div class="text-right font-mono text-[10px] text-gc-muted">
            <p>{{ __('Active layers') }}: {{ $defense['summary']['active_count'] ?? 0 }}</p>
            <p>{{ __('Structure power') }}: +{{ $defense['summary']['total_defense_power'] ?? 0 }}</p>
        </div>
    </div>

    @if (($defense['layers'] ?? []) === [])
        <p class="text-sm text-gc-muted">{{ __('No defense layers online. Build shield, station, or turret structures to activate planetary defenses.') }}</p>
    @else
        <ul class="space-y-3">
            @foreach ($defense['layers'] as $layer)
                <li class="gc-panel gc-panel-compact border border-gc-border/80">
                    <div class="flex flex-wrap justify-between gap-2">
                        <div>
                            <p class="font-semibold text-gc-text">{{ str_replace('_', ' ', ucfirst($layer['key'])) }}</p>
                            <p class="font-mono text-[10px] uppercase text-gc-muted mt-0.5">
                                {{ $layer['type_label'] }} · {{ $layer['state_label'] }} · {{ __('Lv') }} {{ $layer['level'] }}
                            </p>
                        </div>
                        <span @class([
                            'gc-badge text-[10px]',
                            'gc-badge--ok' => $layer['state'] === 'active',
                            'gc-badge--warn' => in_array($layer['state'], ['damaged', 'depleted', 'recharging'], true),
                            'gc-badge--danger' => in_array($layer['state'], ['destroyed', 'offline'], true),
                        ])>{{ $layer['state_label'] }}</span>
                    </div>
                    <div class="mt-3">
                        <div class="h-2 rounded-full bg-gc-s3 overflow-hidden">
                            <div class="h-full bg-gc-accent/70" style="width: {{ $layer['hp_percent'] }}%"></div>
                        </div>
                        <p class="font-mono text-[10px] text-gc-muted mt-1">
                            {{ __('Integrity') }} {{ number_format($layer['current_hp']) }} / {{ number_format($layer['max_hp']) }}
                            @if ($layer['defense_power'] > 0)
                                · +{{ $layer['defense_power'] }} {{ __('defense power') }}
                            @endif
                            @if ($layer['shield_absorb_percent'] > 0)
                                · {{ (int) round($layer['shield_absorb_percent'] * 100) }}% {{ __('absorb') }}
                            @endif
                        </p>
                        @if ($layer['recharges_at'])
                            <p class="text-[10px] text-gc-cyan mt-1">{{ __('Recharges') }} {{ $layer['recharges_at'] }} UTC</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
