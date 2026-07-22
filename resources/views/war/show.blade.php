<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Battle') }} #{{ $battle->id }}</p>
                <h1 class="text-xl font-semibold text-gc-text capitalize">{{ $battle->status->value }}</h1>
                @if ($battle->winner_side)
                    <p class="font-mono text-xs text-gc-cyan/80 mt-1">{{ __('Winner: :side', ['side' => $battle->winner_side->value]) }}</p>
                @endif
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-4 pb-24">
        @if (session('status'))
            <p class="gc-badge gc-badge--ready">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="gc-panel gc-panel-body text-sm text-red-300">{{ $errors->first() }}</div>
        @endif

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Participants') }}</h2>
            <ul class="divide-y divide-gc-border font-mono text-sm">
                @foreach ($battle->participants as $participant)
                    <li class="py-2 flex justify-between">
                        <span>{{ $participant->user?->name }} <span class="text-gc-muted text-xs">({{ $participant->role->value }})</span></span>
                        <span class="text-gc-cyan">{{ $participant->effective_power ?? '—' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($battle->resolution_note)
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Resolution') }}</h2>
                <p class="font-mono text-xs text-gc-muted leading-relaxed">{{ $battle->resolution_note }}</p>
                <p class="font-mono text-xs mt-2">{{ __('Totals: :atk vs :def', ['atk' => $battle->attacker_power, 'def' => $battle->defender_power]) }}</p>
                @can('view', $battle)
                    @if ($battle->status->value === 'resolved')
                        <a href="{{ route('battles.show', $battle) }}" class="gc-btn gc-btn--ghost mt-4 inline-flex">{{ __('Full battle report') }}</a>
                    @endif
                @endcan
            </section>
        @endif

        @if ($battle->isPending())
            <section class="gc-panel gc-panel-body flex flex-wrap gap-2">
                <form method="post" action="{{ route('war.join-attack', $battle) }}">@csrf
                    <button type="submit" class="gc-btn gc-btn--ghost">{{ __('Join attack') }}</button>
                </form>
                <form method="post" action="{{ route('war.join-defense', $battle) }}">@csrf
                    <button type="submit" class="gc-btn gc-btn--ghost">{{ __('Support defense') }}</button>
                </form>
                <form method="post" action="{{ route('war.launch', $battle) }}">@csrf
                    <button type="submit" class="gc-btn gc-btn--primary">{{ __('Launch') }}</button>
                </form>
            </section>
        @endif

        <a href="{{ route('war.index') }}" class="font-mono text-xs text-gc-cyan">{{ __('← War board') }}</a>
    </div>
</x-commander-layout>
