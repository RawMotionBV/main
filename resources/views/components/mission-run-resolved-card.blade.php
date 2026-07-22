@props(['run'])

@php
    $mission = $run->mission;
    $failed = $run->status->value === 'failed';
@endphp

<li @class([
    'gc-tactical-card font-mono text-[11px] text-gc-muted',
    'border-gc-danger/30 bg-gc-danger/[0.05]' => $failed,
    'border-gc-green/30 bg-gc-green/[0.04]' => ! $failed,
])>
    <p class="text-gc-text text-sm font-sans font-medium">{{ $mission?->title ?? __('Mission') }}</p>
    <p class="mt-1">
        <span @class(['text-gc-danger' => $failed, 'text-gc-green' => ! $failed])>
            {{ $failed ? __('Failed') : __('Completed') }}
        </span>
        @if ($run->outcome)
            · {{ $run->outcome->value }}
        @endif
    </p>
</li>
