<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Season operations')])
    </x-slot>

    @if (session('rollover_result'))
        @php($r = session('rollover_result'))
        <div class="gc-panel gc-panel-body mb-6 border-l-2 border-gc-accent max-w-3xl">
            <p class="text-gc-accent font-medium">{{ __('Rollover completed successfully.') }}</p>
            <p class="text-sm text-gc-secondary mt-1">
                {{ __('Archived: :name', ['name' => $r['archived_round']->name ?? '—']) }}
                @if (! empty($r['next_round']))
                    · {{ __('New round: :name', ['name' => $r['next_round']->name]) }}
                @endif
            </p>
        </div>
    @endif

    <section class="gc-panel gc-panel-body mb-6 max-w-3xl">
        <h2 class="gc-section-title">{{ __('Current season') }}</h2>
        @if ($active)
            <dl class="text-sm space-y-2 gc-data mt-3">
                <div class="flex justify-between"><dt class="text-gc-muted">{{ __('Name') }}</dt><dd>{{ $active->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-gc-muted">{{ __('Status') }}</dt><dd>{{ $active->lifecycleLabel() }}</dd></div>
                <div class="flex justify-between"><dt class="text-gc-muted">{{ __('Start') }}</dt><dd>{{ $active->start_at->format('Y-m-d H:i') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gc-muted">{{ __('End') }}</dt><dd>{{ $active->end_at->format('Y-m-d H:i') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gc-muted">{{ __('Duration') }}</dt><dd>{{ $active->duration_weeks }} {{ __('weeks') }}</dd></div>
            </dl>
            @if ($active->isEndingSoon())
                <p class="text-amber-400/90 text-sm mt-3">{{ __('Ending within 3 days — review rollover preview.') }}</p>
            @endif
            @if ($active->hasEnded())
                <p class="text-amber-400/90 text-sm mt-3">{{ __('Scheduled end date has passed.') }}</p>
            @endif
            @if (! $active->rolled_over_at)
                <a href="{{ route('admin.game-rounds.rollover', $active) }}" class="gc-admin-btn gc-admin-btn--primary mt-4 inline-block">{{ __('Preview rollover') }}</a>
                <a href="{{ route('admin.game-rounds.report-candidate', $active) }}" class="gc-admin-btn mt-4 ml-2 inline-block">{{ __('End-of-season report preview') }}</a>
            @endif
        @else
            <p class="text-gc-muted text-sm">{{ __('No active round. Create one under Game rounds.') }}</p>
        @endif
        <div class="flex flex-wrap gap-2 mt-4 text-sm">
            <a href="{{ route('admin.season-reports.index') }}" class="text-gc-accent hover:underline">{{ __('Archived reports') }}</a>
            ·
            <a href="{{ route('admin.game-rounds.index') }}" class="text-gc-accent hover:underline">{{ __('All rounds') }}</a>
            ·
            <a href="{{ route('admin.balance.index') }}" class="text-gc-accent hover:underline">{{ __('Balance dashboard') }}</a>
            ·
            <a href="{{ route('admin.simulation.index') }}" class="text-gc-accent hover:underline">{{ __('Simulation') }}</a>
        </div>
    </section>

    <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Round history') }}</h2>
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Season') }}</th>
                    <th>{{ __('Dates') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($history as $round)
                    <tr>
                        <td>{{ $round->name }} <span class="text-gc-muted text-xs">#{{ $round->sequence }}</span></td>
                        <td class="gc-data text-xs">{{ $round->start_at?->format('Y-m-d') }} → {{ $round->end_at?->format('Y-m-d') }}</td>
                        <td>{{ $round->lifecycleLabel() }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if ($round->archive)
                                <a href="{{ route('admin.game-rounds.archive', $round) }}" class="text-gc-accent hover:underline">{{ __('Report') }}</a>
                            @elseif (! $round->rolled_over_at && in_array($round->status, ['active', 'ending']))
                                <a href="{{ route('admin.game-rounds.rollover', $round) }}" class="text-gc-accent hover:underline">{{ __('Rollover') }}</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</x-admin-layout>
