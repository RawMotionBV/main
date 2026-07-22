@props(['row'])

@php
    /** @var array{faction: \App\Models\Faction, reputation_value: int, stance: \App\Enums\FactionStance, actions: array} $row */
    $faction = $row['faction'];
    $stance = $row['stance'];
    $stanceStyles = [
        'hostile' => 'text-gc-danger border-gc-danger/40',
        'unfriendly' => 'text-gc-amber border-gc-amber/30',
        'neutral' => 'text-gc-muted border-gc-border',
        'friendly' => 'text-gc-green border-gc-green/30',
        'allied' => 'text-gc-cyan border-gc-cyan/30',
    ];
    $stanceClass = $stanceStyles[$stance->value] ?? 'text-gc-muted border-gc-border';
@endphp

<li class="gc-card">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="font-medium text-sm text-gc-text">{{ $faction->name }}</p>
            <p class="text-xs text-gc-muted mt-1 leading-relaxed">{{ $faction->description }}</p>
            <p class="font-mono text-[10px] text-gc-cyan/70 mt-1">{{ $faction->doctrine }}</p>
        </div>
        <div class="text-right shrink-0">
            <span class="gc-badge {{ $stanceClass }}">
                {{ $stance->value }}
            </span>
            <p class="font-mono text-[11px] text-gc-amber mt-1 tabular-nums">{{ $row['reputation_value'] }} rep</p>
        </div>
    </div>

    @if ($faction->is_playable)
        <p class="font-mono text-[10px] text-gc-green/80">{{ __('Your registered command affiliation.') }}</p>
    @endif

    <div class="space-y-2 pt-1">
        @foreach ($row['actions'] as $action)
            @if ($action['available'])
                <form method="POST" action="{{ route('diplomacy.act', ['faction' => $faction, 'action' => $action['key']]) }}" data-gc-submit-lock>
                    @csrf
                    <button type="submit" class="gc-btn-primary w-full text-left" data-gc-loading-label="{{ __('Transmitting…') }}">
                        <span class="font-medium">{{ $action['label'] }}</span>
                        <span class="block text-xs text-gc-muted font-normal mt-0.5">{{ $action['detail'] }}</span>
                    </button>
                </form>
            @else
                <div class="rounded-md border border-gc-border/50 bg-gc-surface/30 px-3 py-2.5">
                    <p class="text-sm text-gc-muted">{{ $action['label'] }}</p>
                    @if ($action['blocked_reason'])
                        <p class="font-mono text-[10px] text-amber-400/90 mt-0.5 leading-relaxed">{{ $action['blocked_reason'] }}</p>
                    @else
                        <p class="font-mono text-[10px] text-gc-muted mt-0.5">{{ __('Channel unavailable.') }}</p>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</li>
