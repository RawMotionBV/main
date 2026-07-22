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
                <span class="gc-label-tactical">{{ strtoupper($log->winner_side->value) }}</span>
                <span class="text-gc-muted">{{ $log->resolved_at->format('Y-m-d H:i') }} UTC</span>
            </div>

            <ul class="space-y-2 text-sm text-gc-secondary">
                @foreach ($summaryLines as $line)
                    <li @class(['font-medium text-gc-primary' => str_starts_with($line, '•')])>{{ $line }}</li>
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
