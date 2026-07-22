@props([
    'playerResource',
    'canStartMission' => true,
    'activeMissionCount' => 0,
    'maxActiveMissions' => 1,
    'missionBlockReason' => null,
    'miningCooldownUntil' => null,
    'currentSector' => null,
    'travelCooldownUntil' => null,
])

<section {{ $attributes->merge(['class' => 'gc-desktop-hud']) }} aria-label="{{ __('Command telemetry') }}">
    <div class="gc-desktop-hud-resources">
        <p class="gc-desktop-hud-label">{{ __('Resource telemetry') }}</p>
        @if ($playerResource)
            <div class="gc-desktop-hud-resource-row">
                @foreach ([
                    ['key' => 'credits', 'label' => __('Credits'), 'icon' => '◎', 'mod' => 'credits'],
                    ['key' => 'iron', 'label' => __('Iron'), 'icon' => '◆', 'mod' => ''],
                    ['key' => 'crystal', 'label' => __('Crystal'), 'icon' => '◇', 'mod' => ''],
                    ['key' => 'gas', 'label' => __('Gas'), 'icon' => '○', 'mod' => ''],
                ] as $res)
                    <div @class([
                        'gc-resource-meter',
                        'gc-resource-meter--'.$res['mod'] => $res['mod'] !== '',
                    ])>
                        <span class="gc-resource-meter__label">
                            <span>{{ $res['label'] }}</span>
                            <span aria-hidden="true" class="text-gc-muted/70">{{ $res['icon'] }}</span>
                        </span>
                        <span class="gc-resource-meter__value">
                            {{ number_format($playerResource->{$res['key']}) }}
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="font-mono text-xs text-gc-muted">{{ __('Ledger offline') }}</p>
        @endif
    </div>

    <div class="gc-desktop-hud-ops">
        <p class="gc-desktop-hud-label">{{ __('Ops status') }}</p>
        <div class="gc-desktop-hud-pills">
            <span @class([
                'gc-desktop-pill',
                'gc-desktop-pill--ok' => $canStartMission && $activeMissionCount < $maxActiveMissions,
                'gc-desktop-pill--warn' => ! $canStartMission || $activeMissionCount >= $maxActiveMissions,
            ])>
                {{ __('Missions') }} {{ $activeMissionCount }}/{{ $maxActiveMissions }}
            </span>
            <span @class([
                'gc-desktop-pill',
                'gc-desktop-pill--ok' => ! $miningCooldownUntil || $miningCooldownUntil->isPast(),
                'gc-desktop-pill--warn' => $miningCooldownUntil && $miningCooldownUntil->isFuture(),
            ])>
                @if ($miningCooldownUntil && $miningCooldownUntil->isFuture())
                    {{ __('Mining') }} {{ $miningCooldownUntil->format('H:i') }}
                @else
                    {{ __('Mining ready') }}
                @endif
            </span>
            @if ($currentSector)
                <span class="gc-desktop-pill gc-desktop-pill--neutral">
                    {{ $currentSector->name }}
                </span>
            @endif
        </div>
    </div>

    <div class="gc-desktop-hud-theaters">
        <p class="gc-desktop-hud-label">{{ __('Theaters') }}</p>
        <nav class="flex flex-wrap gap-2">
            <a href="{{ route('sectors.index') }}" class="gc-desktop-theater-link">{{ __('Map') }}</a>
            <a href="{{ route('diplomacy.index') }}" class="gc-desktop-theater-link">{{ __('Diplomacy') }}</a>
            <a href="{{ route('combat.index') }}" class="gc-desktop-theater-link">{{ __('Combat') }}</a>
            <a href="#missions" class="gc-desktop-theater-link">{{ __('Contracts') }}</a>
            <a href="#fleet" class="gc-desktop-theater-link">{{ __('Fleet') }}</a>
            <a href="#onboarding-log" class="gc-desktop-theater-link">{{ __('Signal log') }}</a>
        </nav>
    </div>
</section>
