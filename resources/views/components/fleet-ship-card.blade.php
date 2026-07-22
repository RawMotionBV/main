@props(['ship'])

@php
    $statusMod = match ($ship->status->value) {
        'idle' => 'idle',
        'active' => 'active',
        'damaged' => 'damaged',
        default => 'idle',
    };
    $statusTone = match ($ship->status->value) {
        'idle' => 'text-gc-green',
        'active' => 'text-gc-amber',
        'damaged' => 'text-gc-danger',
        default => 'text-gc-muted',
    };
@endphp

<li @class(['gc-fleet-unit', 'gc-fleet-unit--'.$statusMod])>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-medium text-sm text-gc-text truncate">{{ $ship->name }}</p>
            <p class="font-mono text-[11px] text-gc-muted">{{ $ship->ship_class }}</p>
        </div>
        <span @class(['gc-fleet-status', $statusTone])>
            {{ $ship->status->value }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-x-3 gap-y-1 font-mono text-[11px] text-gc-muted border-t border-gc-border/60 pt-2 mt-1">
        <div class="flex justify-between gap-2 col-span-2">
            <dt>{{ __('Health') }}</dt>
            <dd class="text-gc-text tabular-nums">{{ $ship->health }} / {{ $ship->fullHealth() }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('ATK') }}</dt>
            <dd class="text-gc-text tabular-nums">{{ $ship->attack }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('DEF') }}</dt>
            <dd class="text-gc-text tabular-nums">{{ $ship->defense }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('SPD') }}</dt>
            <dd class="text-gc-text tabular-nums">{{ $ship->speed }}</dd>
        </div>
        <div class="flex justify-between gap-2">
            <dt>{{ __('Repair') }}</dt>
            <dd class="text-gc-amber tabular-nums">{{ number_format($ship->repair_cost_credits) }} CR</dd>
        </div>
    </dl>

    @if ($ship->status === \App\Enums\ShipStatus::Damaged)
        <form method="POST" action="{{ route('ships.repair', $ship) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-primary w-full" data-gc-loading-label="{{ __('Repairing…') }}">
                {{ __('Authorize repair') }}
            </button>
        </form>
    @elseif ($ship->status === \App\Enums\ShipStatus::Idle)
        <p class="font-mono text-[10px] text-gc-muted pt-0.5">{{ __('Hull intact — standing by for orders.') }}</p>
    @endif
</li>
