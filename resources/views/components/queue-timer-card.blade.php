@props(['item'])

@php
    $title = $item->meta['title'] ?? $item->subject_key;
    $typeLabel = $item->queue_type->value;
@endphp

<div class="gc-panel gc-panel-compact">
    <div class="flex justify-between gap-3 items-start">
        <div>
            <p class="gc-label-tactical">{{ ucfirst($typeLabel) }}</p>
            <p class="font-tactical text-sm text-gc-accent">{{ $title }}</p>
            @if ($item->quantity > 1)
                <p class="text-xs text-gc-muted mt-1">{{ __('Quantity: :n', ['n' => $item->quantity]) }}</p>
            @endif
        </div>
        <span @class([
            'gc-badge',
            'gc-badge--ok' => $item->status === \App\Enums\TimedQueueStatus::Active,
            'gc-badge--cooldown' => $item->status === \App\Enums\TimedQueueStatus::Queued,
        ])>
            {{ $item->status->value }}
        </span>
    </div>
    @if ($item->status === \App\Enums\TimedQueueStatus::Active && $item->completes_at)
        <p class="font-mono text-xs text-gc-cyan mt-2">
            {{ __('Completes :time UTC', ['time' => $item->completes_at->format('M j, H:i')]) }}
        </p>
    @endif
</div>
