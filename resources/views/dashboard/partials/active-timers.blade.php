@if ($fleetSummary ?? null)
    <section class="gc-panel gc-panel-compact gc-research-dash-summary" aria-label="{{ __('Fleet status') }}">
        <div class="flex items-center justify-between gap-2 mb-2">
            <p class="gc-section-subtitle mb-0">{{ __('Fleets') }}</p>
            @if (($fleetSummary['planet_id'] ?? null))
                <a href="{{ route('planets.fleets', $fleetSummary['planet_id']) }}" class="gc-desktop-theater-link text-xs">{{ __('Manage') }}</a>
            @endif
        </div>
        @if ($fleetSummary['planet_name'] ?? null)
            <p class="text-[10px] text-gc-muted font-mono">{{ $fleetSummary['planet_name'] }}</p>
        @endif
        <p class="text-xs font-mono text-gc-cyan gc-data">
            {{ __(':hangar in hangar', ['hangar' => $fleetSummary['hangar_total']]) }}
            · {{ __(':assigned in fleets', ['assigned' => $fleetSummary['assigned_total']]) }}
            @if (($fleetSummary['fleet_count'] ?? 0) > 0)
                <span class="text-gc-muted"> · {{ __(':n groups', ['n' => $fleetSummary['fleet_count']]) }}</span>
            @endif
        </p>
    </section>
@endif

@if ($shipyardQueueSummary ?? null)
    <section class="gc-panel gc-panel-compact gc-research-dash-summary" aria-label="{{ __('Active ship production') }}">
        <div class="flex items-center justify-between gap-2 mb-2">
            <p class="gc-section-subtitle mb-0">{{ __('Shipyard') }}</p>
            @if (($shipyardQueueSummary['planet_id'] ?? null))
                <a href="{{ route('planets.shipyard', $shipyardQueueSummary['planet_id']) }}" class="gc-desktop-theater-link text-xs">{{ __('Open shipyard') }}</a>
            @endif
        </div>
        @if ($shipyardQueueSummary['planet_name'] ?? null)
            <p class="text-[10px] text-gc-muted font-mono">{{ $shipyardQueueSummary['planet_name'] }}</p>
        @endif
        <p class="font-tactical text-sm text-gc-accent truncate">{{ $shipyardQueueSummary['title'] }}</p>
        @if ($shipyardQueueSummary['quantity_label'] ?? null)
            <p class="text-[10px] text-gc-muted font-mono">{{ $shipyardQueueSummary['quantity_label'] }}</p>
        @endif
        <div class="gc-research-queue__progress-track mt-2" role="progressbar" aria-valuenow="{{ $shipyardQueueSummary['progress_percent'] }}">
            <div class="gc-research-queue__progress-fill" style="width: {{ $shipyardQueueSummary['progress_percent'] }}%"></div>
        </div>
        <p class="text-xs font-mono text-gc-cyan mt-2 gc-data">
            {{ __('Remaining') }}: {{ $shipyardQueueSummary['remaining_label'] }}
            @if (($shipyardQueueSummary['queued_count'] ?? 0) > 0)
                <span class="text-gc-muted"> · {{ __(':n queued', ['n' => $shipyardQueueSummary['queued_count']]) }}</span>
            @endif
        </p>
    </section>
@endif

@if ($buildingQueueSummary ?? null)
    <section class="gc-panel gc-panel-compact gc-research-dash-summary" aria-label="{{ __('Active construction') }}">
        <div class="flex items-center justify-between gap-2 mb-2">
            <p class="gc-section-subtitle mb-0">{{ __('Construction') }}</p>
            @if (($buildingQueueSummary['planet_id'] ?? null))
                <a href="{{ route('planets.buildings', $buildingQueueSummary['planet_id']) }}" class="gc-desktop-theater-link text-xs">{{ __('Open site') }}</a>
            @endif
        </div>
        @if ($buildingQueueSummary['planet_name'] ?? null)
            <p class="text-[10px] text-gc-muted font-mono">{{ $buildingQueueSummary['planet_name'] }}</p>
        @endif
        <p class="font-tactical text-sm text-gc-accent truncate">{{ $buildingQueueSummary['title'] }}</p>
        <div class="gc-research-queue__progress-track mt-2" role="progressbar" aria-valuenow="{{ $buildingQueueSummary['progress_percent'] }}">
            <div class="gc-research-queue__progress-fill" style="width: {{ $buildingQueueSummary['progress_percent'] }}%"></div>
        </div>
        <p class="text-xs font-mono text-gc-cyan mt-2 gc-data">
            {{ __('Remaining') }}: {{ $buildingQueueSummary['remaining_label'] }}
            @if (($buildingQueueSummary['queued_count'] ?? 0) > 0)
                <span class="text-gc-muted"> · {{ __(':n queued', ['n' => $buildingQueueSummary['queued_count']]) }}</span>
            @endif
        </p>
    </section>
@endif

@if ($researchQueueSummary ?? null)
    <section class="gc-panel gc-panel-compact gc-research-dash-summary" aria-label="{{ __('Active research') }}">
        <div class="flex items-center justify-between gap-2 mb-2">
            <p class="gc-section-subtitle mb-0">{{ __('Research lab') }}</p>
            <a href="{{ route('research.index') }}" class="gc-desktop-theater-link text-xs">{{ __('Open queue') }}</a>
        </div>
        <p class="font-tactical text-sm text-gc-accent truncate">{{ $researchQueueSummary['title'] }}</p>
        <div class="gc-research-queue__progress-track mt-2" role="progressbar" aria-valuenow="{{ $researchQueueSummary['progress_percent'] }}">
            <div class="gc-research-queue__progress-fill" style="width: {{ $researchQueueSummary['progress_percent'] }}%"></div>
        </div>
        <p class="text-xs font-mono text-gc-cyan mt-2 gc-data">
            {{ __('Remaining') }}: {{ $researchQueueSummary['remaining_label'] }}
            @if (($researchQueueSummary['queued_count'] ?? 0) > 0)
                <span class="text-gc-muted"> · {{ __(':n queued', ['n' => $researchQueueSummary['queued_count']]) }}</span>
            @endif
        </p>
    </section>
@endif

@if (($activeTimers ?? collect())->isNotEmpty())
    <section class="gc-panel gc-panel-compact" aria-label="{{ __('Active timers') }}">
        <div class="flex items-center justify-between gap-2 mb-3">
            <p class="gc-section-subtitle mb-0">{{ __('Other timers') }}</p>
            <div class="flex gap-2 text-xs">
                <a href="{{ route('research.index') }}" class="gc-desktop-theater-link">{{ __('Research') }}</a>
                <a href="{{ route('shipyard.index') }}" class="gc-desktop-theater-link">{{ __('Shipyard') }}</a>
            </div>
        </div>
        <div class="space-y-2">
            @foreach ($activeTimers as $timer)
                @if (! in_array($timer->queue_type, [\App\Enums\TimedQueueType::Research, \App\Enums\TimedQueueType::Building], true))
                    <x-queue-timer-card :item="$timer" />
                @endif
            @endforeach
        </div>
    </section>
@endif
