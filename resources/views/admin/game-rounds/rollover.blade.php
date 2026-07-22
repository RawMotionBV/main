@php
    $p = $preview;
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Rollover preview: :name', ['name' => $round->name])])
    </x-slot>

    <p class="text-xs text-amber-400/90 mb-4 max-w-3xl border border-amber-500/30 rounded px-3 py-2">
        {{ __('Destructive seasonal reset — preview carefully. Live player progression will change if you reset players.') }}
    </p>

    @if (! empty($p['warnings']))
        <ul class="text-sm text-amber-400 list-disc list-inside mb-4">
            @foreach ($p['warnings'] as $w)
                <li>{{ $w }}</li>
            @endforeach
        </ul>
    @endif

    <div class="grid xl:grid-cols-2 gap-6 mb-8 max-w-5xl">
        <section class="gc-panel gc-panel-body text-sm space-y-3">
            <h2 class="gc-section-title">{{ __('Current round') }}</h2>
            <p>{{ $round->start_at->format('Y-m-d') }} → {{ $round->end_at->format('Y-m-d') }} ({{ $round->duration_weeks }}w)</p>
            <p class="text-gc-muted">{{ __('Days until end: :d', ['d' => $p['days_remaining'] ?? '—']) }}</p>
            <h3 class="gc-label-tactical pt-2">{{ __('Impact counts') }}</h3>
            <ul class="gc-data text-xs space-y-1">
                @foreach ($p['counts'] as $k => $v)
                    <li>{{ str_replace('_', ' ', $k) }}: <strong>{{ $v }}</strong></li>
                @endforeach
            </ul>
        </section>
        <section class="gc-panel gc-panel-body text-sm">
            <h2 class="gc-section-title">{{ __('Next round (planned)') }}</h2>
            <p>{{ $p['next_round']['suggested_name'] }}</p>
            <p class="text-gc-muted text-xs">{{ __('Start ~ :d · :w weeks', ['d' => $p['next_round']['start_at'], 'w' => $p['next_round']['duration_weeks']]) }}</p>
        </section>
    </div>

    <div class="grid md:grid-cols-3 gap-4 mb-8 max-w-5xl text-sm">
        <section class="gc-panel gc-panel-body">
            <h3 class="gc-label-tactical text-gc-accent mb-2">{{ __('Persists') }}</h3>
            <ul class="list-disc list-inside text-gc-secondary text-xs space-y-1">
                @foreach ($p['persist'] as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </section>
        <section class="gc-panel gc-panel-body">
            <h3 class="gc-label-tactical text-amber-400 mb-2">{{ __('Resets') }}</h3>
            <ul class="list-disc list-inside text-gc-secondary text-xs space-y-1">
                @foreach ($p['reset'] as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </section>
        <section class="gc-panel gc-panel-body">
            <h3 class="gc-label-tactical mb-2">{{ __('Archived') }}</h3>
            <ul class="list-disc list-inside text-gc-secondary text-xs space-y-1">
                @foreach ($p['archive'] as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </section>
    </div>

    @if ($p['can_execute'])
        <form method="POST" action="{{ route('admin.game-rounds.rollover.execute', $round) }}" class="gc-panel gc-panel-body max-w-xl space-y-4">
            @csrf
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="reset_players" value="1" checked>
                {{ __('Reset player seasonal progress (recommended)') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="create_next_round" value="1" checked>
                {{ __('Create next 4-week round and activate it') }}
            </label>
            <label class="text-sm block">{{ __('Next round name') }}
                <input type="text" name="next_round_name" value="{{ old('next_round_name', $p['next_round']['suggested_name']) }}" class="gc-admin-input w-full mt-1">
            </label>
            <label class="text-sm block">{{ __('Type ROLLOVER to confirm') }}
                <input type="text" name="confirm_phrase" class="gc-admin-input w-full mt-1 font-mono" autocomplete="off" required>
            </label>
            @error('confirm_phrase')<p class="text-red-400 text-sm">{{ $message }}</p>@enderror
            @error('round')<p class="text-red-400 text-sm">{{ $message }}</p>@enderror
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Execute rollover') }}</button>
        </form>
    @else
        <p class="text-gc-muted">{{ __('Rollover is not available for this round.') }}</p>
    @endif

    <a href="{{ route('admin.game-rounds.operations') }}" class="inline-block mt-6 text-sm text-gc-accent hover:underline">← {{ __('Season operations') }}</a>
</x-admin-layout>
