@props(['run'])

@php
    $mission = $run->mission;
    $ready = $run->isReadyToResolve();
@endphp

<li class="gc-tactical-card gc-tactical-card--active">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-medium text-sm text-gc-text">{{ $mission?->title ?? __('Unknown mission') }}</p>
            <p class="font-mono text-[11px] text-gc-cyan/80 mt-0.5">{{ __('In progress') }}</p>
        </div>
        <span class="gc-badge gc-badge--ready border-gc-cyan/30 text-gc-cyan bg-gc-cyan/5">
            {{ $run->status->value }}
        </span>
    </div>

    <p class="font-mono text-[11px] text-gc-muted">
        @if ($ready)
            {{ __('Ready to resolve.') }}
        @elseif ($run->ends_at)
            {{ __('Completes at :time UTC', ['time' => $run->ends_at->format('H:i')]) }}
        @endif
    </p>

    @if ($ready)
        <form method="POST" action="{{ route('mission-runs.resolve', $run) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-success w-full" data-gc-loading-label="{{ __('Resolving…') }}">
                {{ __('Complete debrief') }}
            </button>
        </form>
    @else
        <p class="font-mono text-[10px] text-gc-muted">{{ __('Return after the mission timer ends to resolve the outcome.') }}</p>
    @endif
</li>
