@props(['row'])

@php
    /** @var array{sector: \App\Models\Sector, discovered: bool, is_current: bool, can_travel: bool} $row */
    $sector = $row['sector'];
    $dangerStyles = [
        'low' => 'text-gc-green border-gc-green/40',
        'medium' => 'text-gc-amber border-gc-amber/40',
        'high' => 'text-gc-danger border-gc-danger/40',
    ];
    $dangerClass = $dangerStyles[$sector->danger_level->value] ?? 'text-gc-muted border-gc-border';
@endphp

<li @class([
    'gc-card',
    'border-gc-cyan/50 bg-gc-cyan/5' => $row['is_current'],
])>
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="font-medium text-sm text-gc-text">
                {{ $sector->name }}
                @if ($row['is_current'])
                    <span class="font-mono text-[10px] text-gc-cyan uppercase">{{ __('You are here') }}</span>
                @endif
            </p>
            @if ($row['discovered'])
                <p class="text-xs text-gc-muted mt-1 leading-relaxed">{{ $sector->description }}</p>
            @else
                <p class="text-xs text-gc-muted mt-1 italic">{{ __('Uncharted — travel here to survey the sector.') }}</p>
            @endif
        </div>
        <span class="gc-badge {{ $dangerClass }}">
            {{ $sector->danger_level->value }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-x-3 gap-y-1 font-mono text-[11px] text-gc-muted">
        <div class="flex justify-between gap-2">
            <dt>{{ __('Focus') }}</dt>
            <dd class="text-gc-text capitalize">{{ $sector->resource_focus->value }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Min level') }}</dt>
            <dd class="text-gc-text">{{ $sector->min_commander_level }}</dd>
        </div>
    </dl>

    @if ($row['is_current'])
        <p class="font-mono text-[10px] text-gc-cyan/80">{{ __('Mining yields favor this sector’s resource focus.') }}</p>
    @elseif ($row['can_travel'])
        <form method="POST" action="{{ route('sectors.travel', $sector) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-primary w-full" data-gc-loading-label="{{ __('Jumping…') }}">
                {{ __('Initiate jump') }}
            </button>
        </form>
    @else
        <p class="font-mono text-[10px] text-amber-400/90 pt-1 leading-relaxed">
            {{ __('Jump unavailable — check cooldown, active missions, or commander level requirements.') }}
        </p>
    @endif
</li>
