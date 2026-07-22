<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Leaderboards') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Season standings') }}</h1>
                @if ($round && $myScore)
                    <p class="font-mono text-xs text-gc-cyan/80 mt-1">{{ __('Your points: :pts', ['pts' => $myScore->points]) }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-4 pb-24">
        @unless ($round)
            <x-empty-state :title="__('No active round')" :body="__('Standings appear when a season round is live.')" icon="★" />
        @else
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Commanders') }}</h2>
                <ol class="font-mono text-sm space-y-1">
                    @forelse ($players as $row)
                        <li class="flex justify-between"><span>#{{ $row->rank }} {{ $row->name }}</span><span class="text-gc-cyan">{{ $row->points }}</span></li>
                    @empty
                        <li class="text-gc-muted text-xs">{{ __('No scores yet.') }}</li>
                    @endforelse
                </ol>
            </section>

            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Alliances') }}</h2>
                <p class="text-[10px] text-gc-muted font-mono mb-2">{{ __('Sum of member commander points.') }}</p>
                <ol class="font-mono text-sm space-y-1">
                    @forelse ($alliances as $row)
                        <li class="flex justify-between"><span>#{{ $row->rank }} {{ $row->name }}</span><span class="text-gc-cyan">{{ $row->points }}</span></li>
                    @empty
                        <li class="text-gc-muted text-xs">{{ __('No alliance scores.') }}</li>
                    @endforelse
                </ol>
            </section>

            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Solo planets') }}</h2>
                <ol class="font-mono text-sm space-y-1">
                    @forelse ($planets as $row)
                        <li class="flex justify-between"><span>#{{ $row->rank }} {{ $row->name }}</span><span class="text-gc-cyan">{{ $row->points }}</span></li>
                    @empty
                        <li class="text-gc-muted text-xs">{{ __('No planet pools yet.') }}</li>
                    @endforelse
                </ol>
            </section>

            <a href="{{ route('war.index') }}" class="font-mono text-xs text-gc-cyan">{{ __('War board →') }}</a>
        @endunless
    </div>
</x-commander-layout>
