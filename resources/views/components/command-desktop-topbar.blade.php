@props([
    'playerProfile' => null,
    'resourceTelemetry' => [],
    'progression' => null,
    'canStartMission' => true,
    'activeMissionCount' => 0,
    'maxActiveMissions' => 1,
    'missionBlockReason' => null,
    'miningCooldownUntil' => null,
    'currentSector' => null,
    'travelCooldownUntil' => null,
    'onboarding' => ['active' => false],
    'researchQueueSummary' => null,
    'buildingQueueSummary' => null,
    'shipyardQueueSummary' => null,
    'fleetSummary' => null,
])

<section {{ $attributes->merge(['class' => 'gc-command-topbar']) }} aria-label="{{ __('Command status') }}">
    <div class="gc-command-topbar__identity">
        <div class="min-w-0">
            <p class="gc-label-tactical mb-0.5">{{ __('Bridge authority') }}</p>
            <p class="gc-heading-page text-lg leading-tight truncate">
                @if ($playerProfile)
                    {{ __('Cmd. :name', ['name' => $playerProfile->commander_name]) }}
                @else
                    {{ Auth::user()->name }}
                @endif
            </p>
            @if ($playerProfile && $progression)
                <p class="font-sans text-xs text-gc-secondary mt-1 gc-data">
                    {{ __('Level :level · Day :day · :faction', [
                        'level' => $progression['level'],
                        'day' => $playerProfile->current_day,
                        'faction' => $playerProfile->faction_name,
                    ]) }}
                </p>
            @endif
        </div>
        @if ($progression)
            <div class="gc-command-topbar__xp hidden xl:block">
                <div class="flex justify-between font-tactical text-[10px] text-gc-muted mb-1 w-40">
                    <span>{{ __('Command XP') }}</span>
                    <span class="gc-data">{{ $progression['percent'] }}%</span>
                </div>
                <div class="h-1 rounded-full bg-gc-s2 border border-gc-border overflow-hidden w-40">
                    <div class="h-full bg-gc-accent/80" style="width: {{ $progression['percent'] }}%"></div>
                </div>
            </div>
        @endif
    </div>

    <div class="gc-command-topbar__status">
        <p class="gc-desktop-hud-label">{{ __('Situation') }}</p>
        <div class="gc-desktop-hud-pills flex-wrap">
            @if ($currentSector)
                <span class="gc-desktop-pill gc-desktop-pill--neutral">
                    {{ $currentSector->name }}
                    <span class="text-gc-muted font-normal">· {{ ucfirst($currentSector->resource_focus->value) }}</span>
                </span>
            @else
                <span class="gc-desktop-pill gc-desktop-pill--warn">{{ __('No sector fix') }}</span>
            @endif
            <span @class([
                'gc-desktop-pill',
                'gc-desktop-pill--ok' => $canStartMission && $activeMissionCount < $maxActiveMissions,
                'gc-desktop-pill--warn' => ! $canStartMission || $activeMissionCount >= $maxActiveMissions,
            ])>
                {{ __('Missions') }} <span class="gc-data">{{ $activeMissionCount }}/{{ $maxActiveMissions }}</span>
            </span>
            <span @class([
                'gc-desktop-pill',
                'gc-desktop-pill--ok' => ! $miningCooldownUntil || $miningCooldownUntil->isPast(),
                'gc-desktop-pill--warn' => $miningCooldownUntil && $miningCooldownUntil->isFuture(),
            ])>
                @if ($miningCooldownUntil && $miningCooldownUntil->isFuture())
                    {{ __('Mining') }} <span class="gc-data">{{ $miningCooldownUntil->format('H:i') }}</span>
                @else
                    {{ __('Mining ready') }}
                @endif
            </span>
            @if ($travelCooldownUntil && $travelCooldownUntil->isFuture())
                <span class="gc-desktop-pill gc-desktop-pill--warn">
                    {{ __('Jump drive') }} <span class="gc-data">{{ $travelCooldownUntil->format('H:i') }}</span>
                </span>
            @endif
            @if ($onboarding['active'] ?? false)
                <span class="gc-desktop-pill gc-desktop-pill--warn">{{ __('Training in progress') }}</span>
            @endif
            @if ($missionBlockReason && ! $canStartMission)
                <span class="gc-desktop-pill gc-desktop-pill--warn" title="{{ $missionBlockReason }}">{{ __('Mission hold') }}</span>
            @endif
            @if ($buildingQueueSummary)
                <a href="{{ route('planets.buildings', $buildingQueueSummary['planet_id']) }}" class="gc-desktop-pill gc-desktop-pill--neutral">
                    {{ __('Build') }}
                    <span class="gc-data">{{ $buildingQueueSummary['remaining_label'] }}</span>
                </a>
            @endif
            @if ($shipyardQueueSummary)
                <a href="{{ route('planets.shipyard', $shipyardQueueSummary['planet_id']) }}" class="gc-desktop-pill gc-desktop-pill--neutral">
                    {{ __('Shipyard') }}
                    <span class="gc-data">{{ $shipyardQueueSummary['remaining_label'] }}</span>
                </a>
            @endif
            @if ($researchQueueSummary)
                <a href="{{ route('research.index') }}" class="gc-desktop-pill gc-desktop-pill--neutral">
                    {{ __('Research') }}
                    <span class="gc-data">{{ $researchQueueSummary['remaining_label'] }}</span>
                </a>
            @endif
        </div>
        <p class="font-sans text-[10px] text-gc-muted mt-2 gc-data">
            {{ __('Ship time') }} {{ now()->format('H:i') }} UTC · {{ __('Cycle day') }}
            @if ($playerProfile)
                <span class="gc-data">{{ $playerProfile->current_day }}</span>
            @endif
        </p>
    </div>

    <nav class="gc-command-topbar__theaters" aria-label="{{ __('Quick theaters') }}">
        <p class="gc-desktop-hud-label">{{ __('Theaters') }}</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('sectors.index') }}" class="gc-desktop-theater-link">{{ __('Map') }}</a>
            <a href="{{ route('diplomacy.index') }}" class="gc-desktop-theater-link">{{ __('Diplomacy') }}</a>
            <a href="{{ route('combat.index') }}" class="gc-desktop-theater-link">{{ __('Combat') }}</a>
            <a href="#missions" class="gc-desktop-theater-link">{{ __('Contracts') }}</a>
            <a href="#fleet" class="gc-desktop-theater-link">{{ __('Fleet') }}</a>
            <a href="#onboarding-log" class="gc-desktop-theater-link">{{ __('Signal log') }}</a>
        </div>
    </nav>
</section>
