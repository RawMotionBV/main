@php
    $d = $data;
    $s = $d['summary'];
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Cohorts & retention')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-4xl">
        {{ __('D1/D7/D30 here mean the share of players who had another gameplay-active day exactly 1, 7, or 30 days after their first meaningful activity day. System/admin-only events are excluded from the cohort anchor and return signal.') }}
    </p>

    <div class="mb-4 flex flex-wrap gap-2 justify-end text-xs">
        @can(\App\Support\AdminPermission::ANALYTICS_VIEW)
            <a href="{{ route('admin.analytics.index') }}" class="gc-admin-btn">{{ __('Game analytics') }}</a>
        @endcan
        @can(\App\Support\AdminPermission::ROUNDS_MANAGE)
            <a href="{{ route('admin.game-rounds.operations') }}" class="gc-admin-btn">{{ __('Season operations') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.retention.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Cohort start from') }}</span>
            <input type="date" name="from" value="{{ $d['filters']['from'] }}" class="gc-admin-input">
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Cohort start to') }}</span>
            <input type="date" name="to" value="{{ $d['filters']['to'] }}" class="gc-admin-input">
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Segment') }}</span>
            <select name="segment" class="gc-admin-input">
                @foreach ($d['segmentOptions'] as $option)
                    <option value="{{ $option['value'] }}" @selected($d['filters']['segment'] === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Apply') }}</button>
        <p class="text-xs text-gc-muted w-full">{{ $d['anchor_explanation'] }}</p>
    </form>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5 mb-6">
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Cohorts') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['cohorts'] ?? 0) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Players in cohorts') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['players'] ?? 0) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('D1 retention') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ ($s['d1']['percent'] ?? null) !== null ? $s['d1']['percent'].'%' : '—' }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ ($s['d1']['retained'] ?? 0) }}/{{ ($s['d1']['eligible'] ?? 0) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('D7 retention') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ ($s['d7']['percent'] ?? null) !== null ? $s['d7']['percent'].'%' : '—' }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ ($s['d7']['retained'] ?? 0) }}/{{ ($s['d7']['eligible'] ?? 0) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('D30 retention') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ ($s['d30']['percent'] ?? null) !== null ? $s['d30']['percent'].'%' : '—' }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ ($s['d30']['retained'] ?? 0) }}/{{ ($s['d30']['eligible'] ?? 0) }}</p>
        </div>
    </div>

    @if ($d['roundRetention']['available'] ?? false)
        <section class="gc-panel gc-panel-body mb-6">
            <h2 class="gc-section-title">{{ __('Current round retention') }}</h2>
            <div class="grid md:grid-cols-4 gap-4 mt-3 text-sm">
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Round') }}</p>
                    <p>{{ $d['roundRetention']['round_name'] }}</p>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Current-round starter cohorts') }}</p>
                    <p class="gc-data">{{ $d['roundRetention']['current_round_cohorts'] }}</p>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Players who first started this round') }}</p>
                    <p class="gc-data">{{ number_format($d['roundRetention']['current_round_starters']) }}</p>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Week 1 players active again in last 7 days') }}</p>
                    <p class="gc-data">
                        {{ ($d['roundRetention']['week1_returning_recently']['percent'] ?? null) !== null ? $d['roundRetention']['week1_returning_recently']['percent'].'%' : '—' }}
                    </p>
                    <p class="text-xs text-gc-muted mt-1">
                        {{ $d['roundRetention']['week1_returning_recently']['retained'] }}/{{ $d['roundRetention']['week1_returning_recently']['eligible'] }}
                    </p>
                </div>
            </div>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-3 mb-6">
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Recent cohort D1 trend'),
            'items' => $d['trends']['d1'],
            'unit' => '%',
        ])
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Recent cohort D7 trend'),
            'items' => $d['trends']['d7'],
            'unit' => '%',
        ])
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Recent cohort D30 trend'),
            'items' => $d['trends']['d30'],
            'unit' => '%',
        ])
    </div>

    <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Cohort overview') }}</h2>
        <p class="text-xs text-gc-muted mt-1">{{ __('Each row is a cohort based on the first gameplay-active day. Percentages use only players old enough to be eligible for that day marker.') }}</p>
        <table class="gc-admin-table text-sm mt-3">
            <thead>
                <tr>
                    <th>{{ __('Cohort day') }}</th>
                    <th class="text-right">{{ __('Size') }}</th>
                    @foreach ($d['retention_days'] as $day)
                        <th class="text-right">{{ __('D:day', ['day' => $day]) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($d['cohorts'] as $row)
                    <tr>
                        <td>
                            {{ $row['anchor_day'] }}
                            @if ($row['is_current_round'])
                                <span class="text-xs text-gc-accent">{{ __('Current round') }}</span>
                            @endif
                        </td>
                        <td class="text-right gc-data">{{ number_format($row['cohort_size']) }}</td>
                        @foreach ($d['retention_days'] as $day)
                            @php($metric = $row['metrics'][$day])
                            @php($pct = $metric['percent'])
                            <td class="text-right">
                                @if ($pct === null)
                                    <span class="text-gc-muted">—</span>
                                @else
                                    <span
                                        class="inline-block min-w-[5.5rem] rounded px-2 py-1 gc-data"
                                        style="background: rgba(49, 196, 141, {{ min(0.75, max(0.08, $pct / 100)) }});"
                                    >
                                        {{ $pct }}%
                                    </span>
                                    <div class="text-[11px] text-gc-muted mt-1">{{ $metric['retained'] }}/{{ $metric['eligible'] }}</div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + count($d['retention_days']) }}" class="text-center text-gc-muted py-6">{{ __('No cohorts found for this date window and segment.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Segment comparison') }}</h2>
        <table class="gc-admin-table text-sm mt-3">
            <thead>
                <tr>
                    <th>{{ __('Segment') }}</th>
                    <th class="text-right">{{ __('Cohorts') }}</th>
                    <th class="text-right">{{ __('Players') }}</th>
                    <th class="text-right">{{ __('D1') }}</th>
                    <th class="text-right">{{ __('D7') }}</th>
                    <th class="text-right">{{ __('D30') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($d['segments'] as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="text-right">{{ $row['cohorts'] }}</td>
                        <td class="text-right gc-data">{{ number_format($row['players']) }}</td>
                        <td class="text-right">{{ $row['d1'] !== null ? $row['d1'].'%' : '—' }}</td>
                        <td class="text-right">{{ $row['d7'] !== null ? $row['d7'].'%' : '—' }}</td>
                        <td class="text-right">{{ $row['d30'] !== null ? $row['d30'].'%' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="gc-panel gc-panel-body">
        <h2 class="gc-section-title">{{ __('Churn signals') }}</h2>
        <div class="grid md:grid-cols-3 gap-4 mt-3">
            <div class="border border-gc-border rounded p-4">
                <p class="gc-label-tactical">{{ __('Cooling off') }}</p>
                <p class="text-2xl font-tactical gc-data">{{ number_format($d['churn']['cooling_off_players']) }}</p>
                <p class="text-xs text-gc-muted mt-1">{{ __('Players active 7-14 days ago, but not in the last 7 days') }}</p>
            </div>
            <div class="border border-gc-border rounded p-4">
                <p class="gc-label-tactical">{{ __('No first mission yet') }}</p>
                <p class="text-2xl font-tactical gc-data">{{ number_format($d['churn']['never_started_mission']) }}</p>
                <p class="text-xs text-gc-muted mt-1">{{ __('Profiles that never started any mission run') }}</p>
            </div>
            <div class="border border-gc-border rounded p-4">
                <p class="gc-label-tactical">{{ __('No mining yet') }}</p>
                <p class="text-2xl font-tactical gc-data">{{ number_format($d['churn']['never_completed_mining']) }}</p>
                <p class="text-xs text-gc-muted mt-1">{{ __('Profiles with no mining completion event logged') }}</p>
            </div>
        </div>
    </section>
</x-admin-layout>
