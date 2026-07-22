@props(['ships'])

@php
    use App\Enums\ShipStatus;
    $idle = $ships->where('status', ShipStatus::Idle)->count();
    $active = $ships->where('status', ShipStatus::Active)->count();
    $damaged = $ships->where('status', ShipStatus::Damaged)->count();
    $total = $ships->count();
@endphp

<div class="gc-fleet-desk-summary hidden lg:flex gap-2 mb-3 flex-wrap" aria-label="{{ __('Fleet readiness summary') }}">
    <span class="gc-desktop-pill gc-desktop-pill--neutral">
        {{ __('Hulls') }} <span class="gc-data">{{ $total }}</span>
    </span>
    <span class="gc-desktop-pill gc-desktop-pill--ok">
        {{ __('Ready') }} <span class="gc-data">{{ $idle }}</span>
    </span>
    @if ($active > 0)
        <span class="gc-desktop-pill gc-desktop-pill--warn">
            {{ __('Deployed') }} <span class="gc-data">{{ $active }}</span>
        </span>
    @endif
    @if ($damaged > 0)
        <span class="gc-desktop-pill gc-desktop-pill--warn border-gc-danger/40 text-gc-danger bg-gc-danger/5">
            {{ __('Damaged') }} <span class="gc-data">{{ $damaged }}</span>
        </span>
    @endif
</div>
