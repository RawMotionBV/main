@props(['mission', 'canStart' => false, 'blockReason' => null, 'commanderLevel' => 1])

@php
    use App\Support\GameBalance;
    use App\Support\ResourceMap;
    $scaledRewards = GameBalance::scaledMissionRewards($mission, $commanderLevel);
    $riskStyles = [
        'low' => 'text-gc-green border-gc-green/30',
        'medium' => 'text-gc-amber border-gc-amber/40',
        'high' => 'text-gc-danger border-gc-danger/40',
    ];
    $riskKey = $mission->risk_level->value;
    $riskClass = $riskStyles[$riskKey] ?? 'text-gc-muted border-gc-border';
@endphp

<li @class([
    'gc-card',
    'border-gc-border/60 bg-gc-surface/40 opacity-60' => ! $mission->is_active,
])>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-medium text-sm text-gc-text">{{ $mission->title }}</p>
            <p class="text-xs text-gc-muted mt-1 leading-relaxed">{{ $mission->description }}</p>
        </div>
        <span class="gc-badge {{ $riskClass }}">
            {{ $mission->risk_level->value }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-x-3 gap-y-1 font-mono text-[11px] text-gc-muted">
        <div class="flex justify-between gap-2 col-span-2">
            <dt>{{ __('Duration') }}</dt>
            <dd class="text-gc-text">{{ $mission->duration_minutes }} min</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Electricity') }}</dt>
            <dd class="text-gc-amber tabular-nums">+{{ number_format(ResourceMap::amount($scaledRewards, ResourceMap::ELECTRICITY)) }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Iron') }}</dt>
            <dd class="text-gc-text tabular-nums">+{{ number_format(ResourceMap::amount($scaledRewards, ResourceMap::IRON)) }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Iridium') }}</dt>
            <dd class="text-gc-text tabular-nums">+{{ number_format(ResourceMap::amount($scaledRewards, ResourceMap::IRIDIUM)) }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Gas') }}</dt>
            <dd class="text-gc-text tabular-nums">+{{ number_format(ResourceMap::amount($scaledRewards, ResourceMap::GAS)) }}</dd>
        </div>
        <div class="flex justify-between gap-2 col-span-2">
            <dt>{{ __('Status') }}</dt>
            <dd @class(['text-gc-text', 'text-gc-muted' => ! $mission->is_active])>
                {{ $mission->is_active ? __('Available') : __('Inactive') }}
            </dd>
        </div>
    </dl>

    @if ($mission->is_active && $canStart)
        <form method="POST" action="{{ route('missions.start', $mission) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-primary w-full" data-gc-loading-label="{{ __('Launching…') }}">
                {{ __('Accept contract') }}
            </button>
        </form>
    @elseif ($mission->is_active && ! $canStart && $blockReason)
        <p class="font-mono text-[10px] text-gc-amber pt-1 leading-relaxed">{{ $blockReason }}</p>
    @elseif ($mission->is_active && ! $canStart)
        <p class="font-mono text-[10px] text-gc-muted pt-1 leading-relaxed">{{ __('Complete your active mission before starting another.') }}</p>
    @endif
</li>
