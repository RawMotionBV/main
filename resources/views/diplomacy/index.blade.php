<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Diplomacy') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Faction channels') }}</h1>
                @if ($diplomacyCooldownUntil && $diplomacyCooldownUntil->isFuture())
                    <p class="mt-2 inline-flex gc-badge gc-badge--cooldown">
                        {{ __('Next transmission at :time UTC', ['time' => $diplomacyCooldownUntil->format('H:i')]) }}
                    </p>
                @else
                    <p class="mt-2 inline-flex gc-badge gc-badge--ready">{{ __('Channels open') }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage">
        <div class="gc-desktop-subpage-layout">
            <div class="gc-desktop-subpage-main space-y-4">
                <section class="gc-panel gc-panel-compact font-mono text-xs text-gc-muted leading-relaxed">
                    {{ __('Mission outcomes in faction space shift standing. Thresholds — hostile ≤ :hostile, unfriendly ≤ :unfriendly, friendly ≥ :friendly, allied ≥ :allied.', [
                        'hostile' => config('galactic.diplomacy.stance_thresholds.hostile_max'),
                        'unfriendly' => config('galactic.diplomacy.stance_thresholds.unfriendly_max'),
                        'friendly' => config('galactic.diplomacy.stance_thresholds.friendly_min'),
                        'allied' => config('galactic.diplomacy.stance_thresholds.allied_min'),
                    ]) }}
                </section>

                @if ($factionRows->isEmpty())
                    <x-empty-state
                        :title="__('No faction data')"
                        :body="__('Diplomatic registry is empty. Seed factions or refresh after command sync.')"
                        icon="◉"
                    />
                @else
                    <ul class="gc-card-grid gc-card-grid--three">
                        @foreach ($factionRows as $row)
                            <x-faction-diplomacy-card :row="$row" />
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-command-desktop-context-rail :title="__('Diplomacy')" />
        </div>
    </div>
</x-commander-layout>
