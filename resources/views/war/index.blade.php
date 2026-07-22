<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('War') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Commander vs commander') }}</h1>
                @if ($round)
                    <p class="font-mono text-xs text-gc-cyan/80 mt-1">
                        {{ $round->name }}
                        @if ($myScore)
                            · {{ __('Round points :pts', ['pts' => $myScore->points]) }}
                        @endif
                        @if ($assignment?->planet)
                            · {{ $assignment->planet->name }}
                        @endif
                    </p>
                @else
                    <p class="font-mono text-xs text-gc-muted mt-1">{{ __('No active season round.') }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-4 pb-24">
        @if (session('status'))
            <p class="gc-badge gc-badge--ready">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="gc-panel gc-panel-body text-sm text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($round)
            <section class="gc-panel gc-panel-body space-y-3">
                <h2 class="gc-section-title">{{ __('Stage attack') }}</h2>
                <p class="text-xs text-gc-muted font-mono">{{ __('Target a defender by user ID (v1). Co-attackers join before launch.') }}</p>
                <form method="post" action="{{ route('war.store') }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    @csrf
                    <label class="flex-1">
                        <span class="font-mono text-[10px] uppercase text-gc-muted">{{ __('Defender user ID') }}</span>
                        <input type="number" name="defender_user_id" required min="1" class="gc-input w-full mt-1" />
                    </label>
                    <button type="submit" class="gc-btn gc-btn--primary">{{ __('Open battle') }}</button>
                </form>
                <a href="{{ route('leaderboards.index') }}" class="text-xs font-mono text-gc-cyan">{{ __('View leaderboards →') }}</a>
            </section>

            @if ($pendingBattles->isNotEmpty())
                <section class="gc-panel gc-panel-body">
                    <h2 class="gc-section-title">{{ __('Pending battles') }}</h2>
                    <ul class="divide-y divide-gc-border">
                        @foreach ($pendingBattles as $battle)
                            <li class="py-3 flex justify-between items-center gap-2">
                                <div>
                                    <a href="{{ route('war.show', $battle) }}" class="font-mono text-sm text-gc-text">
                                        #{{ $battle->id }} · {{ __('vs :name', ['name' => $battle->primaryDefender?->name]) }}
                                    </a>
                                    <p class="text-[10px] text-gc-muted font-mono">{{ $battle->participants->count() }} {{ __('participants') }}</p>
                                </div>
                                <a href="{{ route('war.show', $battle) }}" class="gc-btn gc-btn--ghost text-xs">{{ __('Open') }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($recentBattles->isNotEmpty())
                <section class="gc-panel gc-panel-body">
                    <h2 class="gc-section-title">{{ __('Recent resolutions') }}</h2>
                    <ul class="space-y-2">
                        @foreach ($recentBattles as $battle)
                            <li class="font-mono text-xs text-gc-muted">
                                <a href="{{ route('war.show', $battle) }}" class="text-gc-cyan">#{{ $battle->id }}</a>
                                — {{ $battle->winner_side?->value }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>
</x-commander-layout>
