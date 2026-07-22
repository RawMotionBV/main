@props(['sector' => null, 'travelCooldownUntil' => null])

<section class="gc-panel gc-panel-compact gc-panel--intel hidden lg:block" aria-labelledby="sector-intel-heading">
    <h2 id="sector-intel-heading" class="gc-section-title">{{ __('Sector situation') }}</h2>
    @if ($sector)
        <dl class="space-y-2 font-sans text-sm">
            <div class="flex justify-between gap-3">
                <dt class="text-gc-muted">{{ __('Anchored') }}</dt>
                <dd class="text-gc-text font-medium text-right">{{ $sector->name }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-gc-muted">{{ __('Resource focus') }}</dt>
                <dd class="text-gc-accent capitalize gc-data">{{ $sector->resource_focus->value }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-gc-muted">{{ __('Threat index') }}</dt>
                <dd @class([
                    'gc-data font-medium',
                    'text-gc-success' => $sector->danger_level->value === 'low',
                    'text-gc-warning' => $sector->danger_level->value === 'medium',
                    'text-gc-danger' => $sector->danger_level->value === 'high',
                ])>{{ ucfirst($sector->danger_level->value) }}</dd>
            </div>
            @if ($sector->controllingFaction)
                <div class="flex justify-between gap-3">
                    <dt class="text-gc-muted">{{ __('Controlled by') }}</dt>
                    <dd class="text-gc-secondary text-right">{{ $sector->controllingFaction->name }}</dd>
                </div>
            @endif
        </dl>
        @if ($travelCooldownUntil && $travelCooldownUntil->isFuture())
            <p class="gc-badge gc-badge--cooldown mt-3 w-full justify-center">
                {{ __('Jump drive until :time UTC', ['time' => $travelCooldownUntil->format('H:i')]) }}
            </p>
        @endif
        <a href="{{ route('sectors.index') }}" class="gc-desktop-theater-link inline-block mt-3">{{ __('Open sector map') }}</a>
    @else
        <x-empty-state
            :title="__('No sector fix')"
            :body="__('Open the map to establish a sector lock.')"
            icon="◈"
        />
    @endif
</section>
