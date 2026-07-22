@auth
    <div {{ $attributes->merge(['class' => 'gc-commander-hud']) }}>
        <x-commander-systems-bar />
        <x-commander-resource-bar :telemetry="$commanderResourceTelemetry ?? []" />
    </div>
@endauth
