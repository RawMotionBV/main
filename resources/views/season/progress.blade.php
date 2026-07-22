<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Season') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Seasonal progression') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-6 max-w-xl">
        @if ($round)
            <div class="gc-panel gc-panel-hud gc-panel-body">
                <p class="gc-label-tactical text-gc-muted">{{ __('Active season') }}</p>
                <p class="font-tactical text-lg text-gc-text">{{ $round->name }}</p>
                @if ($round->end_at)
                    <p class="text-sm text-gc-muted mt-1">{{ __('Ends') }} {{ $round->end_at->timezone(config('app.timezone'))->format('M j, Y') }}</p>
                @endif
                <p class="text-sm text-gc-secondary mt-3">
                    {{ __('Progress, unlocks, research and points reset when this season ends. Only your account and history carry over.') }}
                </p>
            </div>

            <div class="gc-hud-grid">
                <div class="gc-hud-chip">
                    <p class="gc-hud-chip-label">{{ __('Season points') }}</p>
                    <p class="gc-hud-chip-value">{{ number_format($seasonPoints) }}</p>
                </div>
                <div class="gc-hud-chip">
                    <p class="gc-hud-chip-label">{{ __('Your rank') }}</p>
                    <p class="gc-hud-chip-value">{{ $rank ? '#'.$rank : '—' }}</p>
                </div>
            </div>

            @foreach ($trees as $tree)
                <section class="gc-panel gc-panel-body">
                    <h2 class="gc-section-title">{{ $tree->name }}</h2>
                    @if ($tree->description)
                        <p class="text-sm text-gc-muted mb-4">{{ $tree->description }}</p>
                    @endif
                    <ul class="space-y-3">
                        @foreach ($tree->nodes as $node)
                            <li class="rounded-gc border border-gc-border px-3 py-3 @if($node->getAttribute('player_unlocked')) border-gc-success/40 @elseif(!$node->getAttribute('prerequisites_met')) opacity-60 @endif">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-tactical text-sm text-gc-text">{{ $node->name }}</p>
                                        @if ($node->description)
                                            <p class="text-xs text-gc-muted mt-1">{{ $node->description }}</p>
                                        @endif
                                    </div>
                                    @if ($node->getAttribute('player_unlocked'))
                                        <span class="gc-badge gc-badge--ready">{{ __('Unlocked') }}</span>
                                    @elseif ($node->getAttribute('prerequisites_met'))
                                        <form method="POST" action="{{ route('season.unlocks.store', $node) }}">
                                            @csrf
                                            <button type="submit" class="gc-btn-primary !w-auto text-xs px-3 py-2">{{ __('Unlock') }}</button>
                                        </form>
                                    @else
                                        <span class="gc-badge gc-badge--blocked">{{ __('Locked') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($trees->isEmpty())
                <p class="text-sm text-gc-muted">{{ __('No seasonal unlock trees configured yet.') }}</p>
            @endif
        @else
            <x-empty-state :title="__('No active season')" :body="__('Check back when the next round opens.')" icon="◎" />
        @endif
    </div>
</x-commander-layout>
