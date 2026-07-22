@php
    $d = $data;
    $k = $d['kpis'];
    $rh = $d['round_health'];
    $cmp = $d['comparison'];
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Game analytics')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Live-ops metrics from player activity (event logs, mission runs, registrations). For theoretical economy tuning use Economy & balance and Simulation.') }}
    </p>

    <div class="mb-4 flex flex-wrap gap-2 justify-end text-xs">
        @can(\App\Support\AdminPermission::RETENTION_VIEW)
            <a href="{{ route('admin.retention.index') }}" class="gc-admin-btn">{{ __('Cohorts & retention') }}</a>
        @endcan
        @can(\App\Support\AdminPermission::BALANCE_VIEW)
            <a href="{{ route('admin.balance.index') }}" class="gc-admin-btn">{{ __('Economy & balance') }}</a>
        @endcan
        @can(\App\Support\AdminPermission::ROUNDS_MANAGE)
            <a href="{{ route('admin.game-rounds.operations') }}" class="gc-admin-btn">{{ __('Season operations') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.analytics.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Time range') }}</span>
            <select name="range" class="gc-admin-input" id="analytics-range-select">
                @foreach ($d['presets'] as $preset)
                    <option value="{{ $preset['value'] }}" @selected($selectedRange === $preset['value'])>{{ $preset['label'] }}</option>
                @endforeach
            </select>
        </label>
        <div id="analytics-custom-dates" class="flex flex-wrap gap-3 @if($selectedRange !== 'custom') hidden @endif">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('From') }}</span>
                <input type="date" name="from" value="{{ $customFrom }}" class="gc-admin-input">
            </label>
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('To') }}</span>
                <input type="date" name="to" value="{{ $customTo }}" class="gc-admin-input">
            </label>
        </div>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Apply') }}</button>
        <p class="text-xs text-gc-muted w-full">{{ $d['range']['label'] }} · {{ \Illuminate\Support\Carbon::parse($d['range']['start'])->format('Y-m-d') }} → {{ \Illuminate\Support\Carbon::parse($d['range']['end'])->format('Y-m-d') }}</p>
    </form>

    @if ($rh['active'] ?? false)
        <section class="gc-panel gc-panel-body mb-6 max-w-4xl">
            <h2 class="gc-section-title">{{ __('Current round health') }}</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-3 text-sm">
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Season') }}</p>
                    <p class="font-medium">{{ $rh['name'] }} <span class="text-gc-muted">#{{ $rh['sequence'] }}</span></p>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Progress') }}</p>
                    <p class="gc-data">{{ __('Day :d of :t', ['d' => $rh['day_of_round'], 't' => $rh['total_days']]) }}</p>
                    <div class="gc-balance-bar-track mt-1"><div class="gc-balance-bar-fill" style="width: {{ $rh['progress_percent'] }}%"></div></div>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Days remaining') }}</p>
                    <p class="gc-data">{{ $rh['days_remaining'] }}</p>
                </div>
                <div>
                    <p class="text-gc-muted text-xs">{{ __('Status') }}</p>
                    <p>{{ $rh['status'] }}</p>
                </div>
            </div>
        </section>
    @elseif (! empty($rh['message']))
        <p class="text-sm text-gc-muted mb-6">{{ $rh['message'] }}</p>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 mb-6">
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Active today') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['dau_today']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Active (7d)') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['wau']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Active in period') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['active_players_period']) }}</p>
            @if ($cmp['available'] ?? false)
                <p class="text-xs mt-1 @if(($cmp['delta']['active_players'] ?? 0) >= 0) text-emerald-400/90 @else text-amber-300/90 @endif">
                    {{ $cmp['delta']['active_players'] !== null ? ($cmp['delta']['active_players'] >= 0 ? '+' : '') . $cmp['delta']['active_players'] . '%' : '—' }}
                    {{ $cmp['label'] }}
                </p>
            @endif
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('New commanders (period)') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['new_players_period']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Round participants') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['round_participants']) }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ __('Distinct players with activity') }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Missions completed') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['missions_completed']) }}</p>
            @if ($cmp['available'] ?? false)
                <p class="text-xs text-gc-muted mt-1">{{ __('Δ :p%', ['p' => $cmp['delta']['missions_completed'] ?? '—']) }}</p>
            @endif
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Missions / active player') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ $k['avg_missions_per_active'] ?? '—' }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Mission credits paid') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['mission_reward_credits']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Mining operations') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($k['mining_operations']) }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ __(':m miners · :p on missions', ['m' => $k['players_mining'], 'p' => $k['players_on_missions']]) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2 mb-6">
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Daily active players'),
            'items' => $d['charts']['daily_active_players'],
            'unit' => __('players'),
        ])
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Mission completions per day'),
            'items' => $d['charts']['mission_completions_daily'],
            'unit' => __('runs'),
        ])
    </div>

    @include('admin.balance.partials.bar-chart', [
        'title' => __('Economy flow (period totals)'),
        'items' => $d['charts']['economy_sources_vs_sinks'],
        'unit' => '',
    ])

    <section class="gc-panel gc-panel-body mt-6 mb-6">
        <h2 class="gc-section-title">{{ __('Economy detail') }}</h2>
        <div class="grid md:grid-cols-2 gap-6 text-sm mt-3">
            <div>
                <h3 class="text-gc-accent text-xs uppercase tracking-wide mb-2">{{ __('Sources') }}</h3>
                <ul class="gc-data space-y-1 text-xs">
                    <li>{{ __('Mission credits') }}: {{ number_format($d['economy']['sources']['mission_credits']) }}</li>
                    <li>{{ __('Mission resources (I/C/G)') }}: {{ number_format($d['economy']['sources']['mission_resources']) }}</li>
                    <li>{{ __('Daily rewards (est.)') }}: {{ number_format($d['economy']['sources']['daily_reward_credits_est']) }} CR</li>
                    <li>{{ __('Mining runs') }}: {{ number_format($d['economy']['sources']['mining_operation_count']) }}</li>
                </ul>
            </div>
            <div>
                <h3 class="text-gc-accent text-xs uppercase tracking-wide mb-2">{{ __('Sinks & balance') }}</h3>
                <ul class="gc-data space-y-1 text-xs">
                    <li>{{ __('Ship repairs (est.)') }}: {{ number_format($d['economy']['sinks']['ship_repair_credits_est']) }} CR</li>
                    <li>{{ __('Credits / active player (missions)') }}: {{ $d['economy']['per_active_player']['credits_from_missions'] }}</li>
                    <li>{{ __('Missions / active player') }}: {{ $d['economy']['per_active_player']['missions_completed'] }}</li>
                </ul>
                <p class="text-gc-muted text-xs mt-3">{{ $d['economy']['sinks']['note'] }}</p>
            </div>
        </div>
    </section>

    <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Mission performance') }}</h2>
        <table class="gc-admin-table text-sm mt-3">
            <thead>
                <tr>
                    <th>{{ __('Mission') }}</th>
                    <th class="text-right">{{ __('Attempts') }}</th>
                    <th class="text-right">{{ __('Completed') }}</th>
                    <th class="text-right">{{ __('Failed') }}</th>
                    <th class="text-right">{{ __('Completion %') }}</th>
                    <th class="text-right">{{ __('Avg duration') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($d['missions'] as $row)
                    <tr>
                        <td>{{ $row['title'] }}</td>
                        <td class="text-right gc-data">{{ $row['attempts'] }}</td>
                        <td class="text-right">{{ $row['completed'] }}</td>
                        <td class="text-right">{{ $row['failed'] }}</td>
                        <td class="text-right">{{ $row['completion_rate'] !== null ? $row['completion_rate'].'%' : '—' }}</td>
                        <td class="text-right">{{ $row['avg_duration_minutes'] !== null ? $row['avg_duration_minutes'].' min' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-gc-muted py-4">{{ __('No mission activity in this period.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="gc-panel gc-panel-body mb-6">
        <h2 class="gc-section-title">{{ __('Progression snapshot') }}</h2>
        <p class="text-xs text-gc-muted mb-3">{{ $d['progression']['note'] }}</p>
        <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm gc-data">
            <div><dt class="text-gc-muted text-xs">{{ __('Avg level') }}</dt><dd class="text-lg">{{ $d['progression']['avg_level'] }}</dd></div>
            <div><dt class="text-gc-muted text-xs">{{ __('Avg XP') }}</dt><dd class="text-lg">{{ number_format($d['progression']['avg_experience']) }}</dd></div>
            <div><dt class="text-gc-muted text-xs">{{ __('New profiles (period)') }}</dt><dd class="text-lg">{{ $d['progression']['new_profiles_in_period'] }}</dd></div>
            <div><dt class="text-gc-muted text-xs">{{ __('Level 5+') }}</dt><dd class="text-lg">{{ $d['progression']['milestones']['level_5_plus'] }}</dd></div>
        </dl>
    </section>

    <script>
        document.getElementById('analytics-range-select')?.addEventListener('change', function () {
            const box = document.getElementById('analytics-custom-dates');
            if (!box) return;
            box.classList.toggle('hidden', this.value !== 'custom');
        });
    </script>
</x-admin-layout>
