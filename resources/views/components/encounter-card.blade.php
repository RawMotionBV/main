@props(['encounter', 'canEngage' => true])

@php
    $dangerStyles = [
        'low' => 'text-gc-green border-gc-green/40',
        'medium' => 'text-gc-amber border-gc-amber/40',
        'high' => 'text-gc-danger border-gc-danger/40',
    ];
    $dangerClass = $dangerStyles[$encounter->danger_level->value] ?? 'text-gc-muted border-gc-border';
@endphp

<li class="gc-card">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="font-medium text-sm text-gc-text">{{ $encounter->title }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ $encounter->description }}</p>
        </div>
        <span class="gc-badge {{ $dangerClass }}">
            {{ $encounter->danger_level->value }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-x-3 gap-y-1 font-mono text-[11px] text-gc-muted">
        <div class="flex justify-between col-span-2">
            <dt>{{ __('Type') }}</dt>
            <dd class="text-gc-text capitalize">{{ str_replace('_', ' ', $encounter->encounter_type) }}</dd>
        </div>
        <div class="flex justify-between">
            <dt>{{ __('Rewards') }}</dt>
            <dd class="text-gc-amber tabular-nums">{{ $encounter->reward_credits }} CR</dd>
        </div>
        <div class="flex justify-between">
            <dt>{{ __('Risk') }}</dt>
            <dd class="text-gc-danger tabular-nums">−{{ $encounter->penalty_credits }} CR loss</dd>
        </div>
    </dl>

    @if ($canEngage)
        <form method="POST" action="{{ route('combat.engage', $encounter) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-danger w-full" data-gc-loading-label="{{ __('Engaging…') }}">
                {{ __('Engage hostiles') }}
            </button>
        </form>
    @else
        <p class="font-mono text-[10px] text-amber-400/90 pt-1 leading-relaxed">
            {{ __('Engagement locked — repair ships, wait out combat cooldown, or return when the fleet is combat-ready.') }}
        </p>
    @endif
</li>
