<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Alliances') }}</p>
                    <h1 class="text-xl font-semibold text-gc-text">{{ __('Planet alliances') }}</h1>
                    @if ($round)
                        <p class="text-xs text-gc-muted mt-1">{{ $round->name }} · {{ __('Sector = planet for v1') }}</p>
                    @endif
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('alliances.leaderboards') }}" class="gc-btn gc-btn-secondary text-sm">{{ __('Leaderboards') }}</a>
                    @if ($round && ! $membership)
                        <a href="{{ route('alliances.create') }}" class="gc-btn gc-btn-primary text-sm">{{ __('Found alliance') }}</a>
                    @endif
                </div>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-6">
        @if (! $round)
            <x-empty-state :title="__('No active round')" :body="__('Alliances are bound to the active game round.')" icon="⚑" />
        @else
            <section class="gc-panel gc-panel-compact font-mono text-xs text-gc-muted">
                @if ($round->isPreSeason())
                    <span class="gc-badge gc-badge--ready">{{ __('Pre-season') }}</span>
                    {{ __('Found and join alliances for :round until :date.', [
                        'round' => $round->name,
                        'date' => $round->active_season_start_at?->format('Y-m-d H:i') ?? __('active season start'),
                    ]) }}
                @elseif ($round->isAllianceSeasonActive())
                    <span class="gc-badge gc-badge--cooldown">{{ __('Active season') }}</span>
                    {{ __('Rosters locked — competition scoring in progress.') }}
                @endif
                @if ($registrationRound && $registrationRound->id !== $round?->id)
                    <p class="mt-2">{{ __('Upcoming registration') }}: <strong>{{ $registrationRound->name }}</strong></p>
                @endif
            </section>
            @if ($membership)
                <section class="gc-panel gc-panel-body">
                    <p class="text-sm text-gc-accent">{{ __('Your alliance this round') }}</p>
                    <p class="font-tactical text-lg text-gc-text mt-1">
                        [{{ $membership->alliance->tag }}] {{ $membership->alliance->name }}
                    </p>
                    <a href="{{ route('alliances.show', $membership->alliance) }}" class="gc-btn gc-btn-secondary text-sm mt-3 inline-flex">{{ __('Open alliance') }}</a>
                </section>
            @endif

            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Alliances on :planet', ['planet' => $currentSector?->name ?? __('your sector')]) }}</h2>
                @if ($alliances->isEmpty())
                    <p class="text-sm text-gc-muted mt-2">{{ __('No alliances founded here yet.') }}</p>
                @else
                    <ul class="divide-y divide-gc-border mt-3">
                        @foreach ($alliances as $alliance)
                            <li class="py-3 flex flex-wrap justify-between gap-2 items-center">
                                <div>
                                    <span class="font-mono text-gc-accent">[{{ $alliance->tag }}]</span>
                                    <a href="{{ route('alliances.show', $alliance) }}" class="text-gc-text font-medium hover:text-gc-accent">{{ $alliance->name }}</a>
                                    @if ($alliance->isActivated())
                                        <span class="gc-badge gc-badge--ready ml-2">{{ __('Active') }}</span>
                                    @else
                                        <span class="gc-badge gc-badge--cooldown ml-2">{{ __('Pending activation') }}</span>
                                    @endif
                                </div>
                                <span class="text-xs text-gc-muted">{{ $alliance->member_count }}/{{ $alliance->max_members }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
</x-commander-layout>
