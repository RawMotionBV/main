{{-- Mobile: single column. Desktop (lg+): mining | mission control | right wing (intel, fleet, log) --}}
<div class="gc-dashboard-wrap">
<div class="gc-command-grid">
    <div class="gc-command-alert">
        <x-onboarding-panel :panel="$onboarding" />
    </div>

    <x-command-desktop-topbar
        class="gc-command-hud hidden lg:block"
        :player-profile="$playerProfile"
        :resource-telemetry="$resourceTelemetry"
        :progression="$progression"
        :can-start-mission="$canStartMission"
        :active-mission-count="$activeMissionCount"
        :max-active-missions="$maxActiveMissions"
        :mission-block-reason="$missionBlockReason"
        :mining-cooldown-until="$miningCooldownUntil"
        :current-sector="$currentSector"
        :travel-cooldown-until="$travelCooldownUntil"
        :onboarding="$onboarding"
        :research-queue-summary="$researchQueueSummary ?? null"
        :building-queue-summary="$buildingQueueSummary ?? null"
        :shipyard-queue-summary="$shipyardQueueSummary ?? null"
        :fleet-summary="$fleetSummary ?? null"
    />

    @php
        $onboardingTarget = ($onboarding['active'] ?? false) ? ($onboarding['target_id'] ?? null) : null;
    @endphp

    <div class="gc-command-mobile gc-mobile-hud-stack lg:hidden">
        <section
            id="onboarding-hud"
            @class([
                'gc-panel gc-panel-compact scroll-mt-28',
                'gc-onboarding-target' => $onboardingTarget === 'onboarding-hud',
            ])
            aria-label="{{ __('Operations status') }}"
        >
            <p class="gc-section-subtitle mb-2">{{ __('Command HUD') }}</p>
            <div class="gc-hud-grid">
                <div class="gc-hud-chip">
                    <p class="gc-hud-chip-label">{{ __('Mission channel') }}</p>
                    <p @class([
                        'gc-hud-chip-value gc-data',
                        'gc-hud-chip-value--ok' => $canStartMission && $activeMissionCount < $maxActiveMissions,
                        'gc-hud-chip-value--warn' => ! $canStartMission || $activeMissionCount >= $maxActiveMissions,
                    ])>
                        {{ $activeMissionCount }} / {{ $maxActiveMissions }} {{ __('active') }}
                    </p>
                    @if ($missionBlockReason && ! $canStartMission)
                        <p class="font-sans text-[10px] text-gc-warning mt-1 leading-snug">{{ $missionBlockReason }}</p>
                    @endif
                </div>
                <div class="gc-hud-chip">
                    <p class="gc-hud-chip-label">{{ __('Mining array') }}</p>
                    @if ($miningCooldownUntil && $miningCooldownUntil->isFuture())
                        <p class="gc-hud-chip-value gc-hud-chip-value--warn gc-data">
                            {{ __('Recharge :time UTC', ['time' => $miningCooldownUntil->format('H:i')]) }}
                        </p>
                    @else
                        <p class="gc-hud-chip-value gc-hud-chip-value--ok">{{ __('Systems ready') }}</p>
                    @endif
                </div>
                <div class="gc-hud-chip col-span-2">
                    <p class="gc-hud-chip-label">{{ __('Sector lock') }}</p>
                    @if ($currentSector)
                        <p class="gc-hud-chip-value">
                            {{ $currentSector->name }}
                            <span class="text-gc-muted font-normal text-xs">
                                · {{ ucfirst($currentSector->resource_focus->value) }} {{ __('focus') }}
                            </span>
                        </p>
                    @else
                        <p class="gc-hud-chip-value gc-hud-chip-value--warn">{{ __('No sector fix — open the map') }}</p>
                    @endif
                </div>
            </div>
        </section>

        @include('dashboard.partials.active-timers')
    </div>

    <aside class="gc-command-rail">
        <section
            id="onboarding-mining"
            @class([
                'gc-panel gc-panel-body scroll-mt-28 lg:scroll-mt-0 gc-command-mining gc-panel--mining',
                'gc-onboarding-target' => $onboardingTarget === 'onboarding-mining',
            ])
            aria-labelledby="mining-heading"
        >
            <h2 id="mining-heading" class="gc-section-title">{{ __('Extraction ops') }}</h2>
            <p class="font-sans text-xs text-gc-secondary mb-3 leading-relaxed lg:hidden">
                {{ __('One shared mining cooldown — choose your next extraction carefully.') }}
            </p>
            <p class="font-sans text-xs text-gc-secondary mb-3 leading-relaxed hidden lg:block">
                {{ __('Extraction queue — shared cooldown across all ops.') }}
            </p>
            <ul class="space-y-3">
                @foreach ($miningActions as $action)
                    <x-mining-action-card :action="$action" />
                @endforeach
            </ul>
        </section>
    </aside>

    <section
        id="missions"
        @class([
            'gc-panel gc-panel-body scroll-mt-28 lg:scroll-mt-0 gc-command-ops gc-command-panel-ops gc-panel--ops gc-mission-desk',
            'gc-onboarding-target' => $onboardingTarget === 'missions',
        ])
        aria-labelledby="missions-heading"
    >
        <header class="gc-mission-desk__head">
            <div>
                <h2 id="missions-heading" class="gc-section-title mb-1">{{ __('Mission control') }}</h2>
                <p class="font-sans text-xs text-gc-secondary hidden lg:block">{{ __('Primary operations — active runs, debriefs, and open contracts.') }}</p>
            </div>
            @if ($missionBlockReason && ! $canStartMission)
                <p class="gc-badge gc-badge--cooldown lg:max-w-xs text-center">{{ $missionBlockReason }}</p>
            @elseif ($canStartMission && $activeMissionCount < $maxActiveMissions)
                <p class="gc-badge gc-badge--ready hidden lg:inline-flex">{{ __('Channel open') }}</p>
            @endif
        </header>

        @if ($activeMissionRuns->isNotEmpty())
            <div class="gc-mission-desk__active mb-5">
                <h3 class="gc-section-subtitle">{{ __('In flight') }}</h3>
                <ul class="space-y-3">
                    @foreach ($activeMissionRuns as $run)
                        <x-mission-run-active-card :run="$run" />
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($resolvedMissionRuns->isNotEmpty())
            <div class="mb-5">
                <h3 class="gc-section-subtitle">{{ __('Debrief archive') }}</h3>
                <ul class="gc-card-grid gc-mission-desk__debrief">
                    @foreach ($resolvedMissionRuns as $run)
                        <x-mission-run-resolved-card :run="$run" />
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <h3 class="gc-section-subtitle">{{ __('Open contracts') }}</h3>
            @if ($missions->isEmpty())
                <x-empty-state
                    :title="__('No contracts on file')"
                    :body="__('The mission catalog is empty. Check back after command updates the operation roster.')"
                    icon="📋"
                />
            @else
                <ul class="gc-card-grid gc-mission-desk__contracts">
                    @foreach ($missions as $mission)
                        <x-mission-catalog-card
                            :mission="$mission"
                            :can-start="$canStartMission"
                            :block-reason="$missionBlockReason"
                            :commander-level="$progression['level'] ?? 1"
                        />
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <aside class="gc-command-wing">
        <section
            id="fleet"
            @class([
                'gc-panel gc-panel-body scroll-mt-28 lg:scroll-mt-0 gc-command-fleet gc-command-panel-fleet gc-panel--fleet',
                'gc-onboarding-target' => $onboardingTarget === 'fleet',
            ])
            aria-labelledby="fleet-heading"
        >
            <div class="flex items-end justify-between gap-3 mb-1">
                <h2 id="fleet-heading" class="gc-section-title mb-0">{{ __('Fleet readiness') }}</h2>
                @if ($playerResource)
                    <p class="font-sans text-[11px] text-gc-warning gc-data shrink-0 lg:hidden">
                        {{ number_format($playerResource->electricity) }} {{ __('Electricity') }}
                    </p>
                @endif
            </div>
            <p class="font-sans text-xs text-gc-secondary mb-2 hidden lg:block">{{ __('Hull status, combat readiness, and repair actions.') }}</p>

            @if ($ships->isEmpty())
                <x-empty-state
                    :title="__('No hulls under command')"
                    :body="__('Your fleet roster is empty.')"
                    icon="🛸"
                />
            @else
                <x-command-fleet-desk-summary :ships="$ships" />
                <details class="gc-disclosure gc-fleet-disclosure mt-3 lg:mt-0" open>
                    <summary class="gc-disclosure__summary">{{ __('Hull roster') }}</summary>
                    <div class="gc-disclosure__body">
                        <ul class="space-y-3 mt-2 lg:mt-3 gc-fleet-desk-list">
                            @foreach ($ships as $ship)
                                <x-fleet-ship-card :ship="$ship" />
                            @endforeach
                        </ul>
                    </div>
                </details>
            @endif
        </section>

        @if ($playerProfile)
            <div class="gc-command-intel gc-command-retention">
                <x-daily-reward-panel :panel="$dailyReward" />
                <x-command-briefings-panel :briefing="$worldBriefing" />
                <x-command-sector-intel :sector="$currentSector" :travel-cooldown-until="$travelCooldownUntil" />
                <x-command-faction-intel :player-profile="$playerProfile" />
            </div>
        @endif

        <section
            id="onboarding-log"
            @class([
                'gc-panel gc-panel-body scroll-mt-28 lg:scroll-mt-0 gc-command-log gc-command-panel-log gc-panel--log',
                'gc-onboarding-target' => $onboardingTarget === 'onboarding-log',
            ])
            aria-labelledby="log-heading"
        >
            <h2 id="log-heading" class="gc-section-title">{{ __('Command reports') }}</h2>
            <p class="font-sans text-xs text-gc-secondary mb-3 hidden lg:block">{{ __('Recent operational signals from fleet, missions, and sector activity.') }}</p>
            <div class="lg:pr-1">
                <x-event-log-feed class="gc-log-feed--desk" :events="$recentEvents" />
            </div>
            <div class="mt-4 flex justify-end">
                <a href="{{ route('support.create') }}" class="gc-admin-btn text-xs">{{ __('Report issue / send feedback') }}</a>
            </div>
        </section>
    </aside>
</div>
</div>
