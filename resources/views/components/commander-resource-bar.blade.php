@props(['telemetry' => []])

<div {{ $attributes->merge(['class' => 'gc-resource-hud-bar', 'id' => 'onboarding-resources']) }} role="region" aria-label="{{ __('Resource status') }}">
    @if (! empty($telemetry))
        <div class="gc-resource-hud-bar__grid">
            @foreach ($telemetry as $resource)
                <div
                    @class([
                        'gc-resource-hud-bar__cell',
                        'gc-resource-hud-bar__cell--near-cap' => $resource['is_near_cap'] ?? false,
                        'gc-resource-hud-bar__cell--at-cap' => $resource['is_at_cap'] ?? false,
                        'gc-resource-hud-bar__cell--'.$resource['mod'] => ($resource['mod'] ?? '') !== '',
                    ])
                    title="{{ $resource['label'] }} · {{ number_format($resource['amount']) }} / {{ number_format($resource['cap']) }} · {{ $resource['rate_label'] }}"
                >
                    <span class="gc-resource-hud-bar__icon" aria-hidden="true">{{ $resource['icon'] }}</span>
                    <span class="gc-resource-hud-bar__name">
                        <span class="gc-resource-hud-bar__name-full">{{ $resource['label'] }}</span>
                        <span class="gc-resource-hud-bar__name-abbr">{{ $resource['abbr'] ?? $resource['label'] }}</span>
                    </span>
                    <span class="gc-resource-hud-bar__amount gc-data">
                        {{ number_format($resource['amount']) }}<span class="gc-resource-hud-bar__cap">/{{ number_format($resource['cap']) }}</span>
                    </span>
                    <span class="gc-resource-hud-bar__rate gc-data">{{ $resource['rate_label'] }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="gc-resource-hud-bar__empty">{{ __('Resource telemetry offline') }}</p>
    @endif
</div>
