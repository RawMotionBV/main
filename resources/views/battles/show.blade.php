<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Battle #:id', ['id' => $battle->id])"
            :subtitle="$log->gameRound?->name"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6 max-w-3xl">
        <section class="gc-panel gc-panel-body">
            <div class="flex flex-wrap gap-2 text-xs mb-4">
                <span class="gc-label-tactical">{{ $log->winner_side ? strtoupper($log->winner_side->value) : __('DRAW') }}</span>
                <span class="text-gc-muted">{{ $log->resolved_at->format('Y-m-d H:i') }} UTC</span>
            </div>

            <ul class="space-y-2 text-sm text-gc-secondary">
                @foreach ($summaryLines as $line)
                    <li @class(['font-medium text-gc-text' => str_starts_with($line, '•')])>{{ $line }}</li>
                @endforeach
            </ul>
        </section>

        @if (is_array($log->battle_snapshots['fleet_strike'] ?? null))
            <section class="gc-panel gc-panel-body text-sm">
                <h2 class="gc-section-title">{{ __('Fleet strike details') }}</h2>
                @php($fs = $log->battle_snapshots['fleet_strike'])
                <dl class="grid grid-cols-2 gap-2 font-mono text-[12px] mt-2">
                    <div><dt class="text-gc-muted">{{ __('Outcome') }}</dt><dd>{{ strtoupper($fs['outcome'] ?? '') }}</dd></div>
                    <div><dt class="text-gc-muted">{{ __('Losses') }}</dt><dd>{{ __('ATK :a · DEF :d', ['a' => $fs['attacker_ships_lost'] ?? 0, 'd' => $fs['defender_ships_lost'] ?? 0]) }}</dd></div>
                </dl>
            </section>
        @endif

        @if (! empty($defenseDetail))
            <section class="gc-panel gc-panel-body text-sm gc-battle-defense">
                <h2 class="gc-section-title">{{ __('Planetary defenses') }}</h2>
                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 font-mono text-[11px] mt-3">
                    <div>
                        <dt class="text-gc-muted uppercase text-[10px]">{{ __('Structure power') }}</dt>
                        <dd class="gc-data">+{{ $defenseDetail['power_bonus'] ?? 0 }}</dd>
                    </div>
                    <div>
                        <dt class="text-gc-muted uppercase text-[10px]">{{ __('Laser contribution') }}</dt>
                        <dd class="gc-data">+{{ $defenseDetail['laser_defense_power'] ?? 0 }}</dd>
                    </div>
                    <div>
                        <dt class="text-gc-muted uppercase text-[10px]">{{ __('Shield absorption') }}</dt>
                        <dd class="gc-data">{{ (int) ($defenseDetail['mitigation']['shield_absorbed'] ?? 0) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gc-muted uppercase text-[10px]">{{ __('Damage blocked') }}</dt>
                        <dd class="gc-data">{{ (int) ($defenseDetail['mitigation']['planet_damage_blocked'] ?? 0) }}</dd>
                    </div>
                    @if (($defenseDetail['laser_retaliation']['extra_attacker_loss_percent'] ?? 0) > 0)
                        <div>
                            <dt class="text-gc-muted uppercase text-[10px]">{{ __('Laser hull pressure') }}</dt>
                            <dd class="gc-data">+{{ $defenseDetail['laser_retaliation']['extra_attacker_loss_percent'] }}%</dd>
                        </div>
                    @endif
                </dl>

                @if (! empty($defenseDetail['structures_after']))
                    <h3 class="font-tactical text-[10px] uppercase tracking-wide text-gc-muted mt-4 mb-2">{{ __('Defense status after battle') }}</h3>
                    <ul class="space-y-2 text-xs">
                        @foreach ($defenseDetail['structures_after'] as $structure)
                            <li class="flex flex-wrap justify-between gap-2 border border-gc-border/60 rounded-gc px-2 py-1.5 bg-gc-s1/80">
                                <span class="text-gc-text">{{ $structure['label'] ?? $structure['layer_key'] }}</span>
                                <span class="text-gc-muted">{{ __('Lv :lvl', ['lvl' => $structure['level'] ?? 1]) }}</span>
                                <span @class([
                                    'font-tactical uppercase text-[10px]',
                                    'text-gc-success' => ($structure['state'] ?? '') === 'active',
                                    'text-gc-warning' => in_array($structure['state'] ?? '', ['damaged', 'depleted'], true),
                                    'text-gc-danger' => ($structure['state'] ?? '') === 'destroyed',
                                ])>{{ $structure['state_label'] ?? $structure['state'] }}</span>
                                <span class="gc-data text-[10px]">{{ ($structure['current_hp'] ?? 0) }}/{{ ($structure['max_hp'] ?? 0) }} HP</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @php($defenseEvent = $log->events->firstWhere('event_type', \App\Enums\BattleLogEventType::DefenseLayersApplied))
                @if ($defenseEvent)
                    <details class="mt-4 text-[11px] text-gc-muted">
                        <summary class="cursor-pointer text-gc-accent">{{ __('Technical defense log') }}</summary>
                        <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-words bg-gc-s0 p-2 rounded-gc border border-gc-border">{{ json_encode($defenseEvent->payload, JSON_PRETTY_PRINT) }}</pre>
                    </details>
                @endif
            </section>
        @endif

        @if ($scoreEvents->isNotEmpty())
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Round score changes') }}</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($scoreEvents as $event)
                        <li class="flex justify-between gap-3 border-b border-gc-border/50 pb-2">
                            <span>{{ $event->playerRoundScore?->user?->name ?? __('Unknown') }}</span>
                            <span @class(['text-emerald-400' => $event->delta > 0, 'text-red-400' => $event->delta < 0])>
                                {{ $event->delta > 0 ? '+' : '' }}{{ $event->delta }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <a href="{{ route('battles.index') }}" class="text-gc-accent hover:underline text-sm">{{ __('Back to battle history') }}</a>
    </div>
</x-commander-layout>
