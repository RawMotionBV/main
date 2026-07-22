@php
    $d = $data;
    $s = $d['summary'];
    $p = $d['pacing'];
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Economy & balance')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Advisory metrics only — gameplay uses source records and GalacticSettings. Edit values via linked CRUD screens or Global settings.') }}
    </p>

    <div class="mb-4 flex justify-end gap-2">
        @can(\App\Support\AdminPermission::ECONOMY_MANAGE)
            <a href="{{ route('admin.economy.index') }}" class="gc-admin-btn text-xs">{{ __('Resource economy') }}</a>
        @endcan
        @can(\App\Support\AdminPermission::ANALYTICS_VIEW)
            <a href="{{ route('admin.analytics.index') }}" class="gc-admin-btn text-xs">{{ __('Game analytics') }}</a>
        @endcan
        <a href="{{ route('admin.simulation.index') }}" class="gc-admin-btn text-xs">{{ __('Simulation sandbox') }}</a>
    </div>

    <form method="GET" action="{{ route('admin.balance.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Mission risk') }}</span>
            <select name="mission_risk" class="gc-admin-input">
                <option value="all">{{ __('All') }}</option>
                @foreach ($d['missionRiskOptions'] as $risk)
                    <option value="{{ $risk }}" @selected($d['filters']['mission_risk'] === $risk)>{{ $risk }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Mine output type') }}</span>
            <select name="mine_resource" class="gc-admin-input">
                <option value="all">{{ __('All') }}</option>
                @foreach ($d['mineResourceOptions'] as $res)
                    <option value="{{ $res }}" @selected($d['filters']['mine_resource'] === $res)>{{ $res }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="show_inactive_missions" value="1" @checked($d['filters']['show_inactive_missions'])>
            <span>{{ __('Include inactive missions') }}</span>
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="show_inactive_mines" value="1" @checked($d['filters']['show_inactive_mines'])>
            <span>{{ __('Include inactive mines') }}</span>
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Apply filters') }}</button>
    </form>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 mb-6">
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Missions (filtered)') }}</p>
            <p class="text-2xl font-tactical text-gc-accent gc-data">{{ $s['mission_count'] }}</p>
            @if ($s['mission_duration_min'] !== null)
                <p class="text-xs text-gc-muted mt-1">{{ __('Duration :min–:max min', ['min' => $s['mission_duration_min'], 'max' => $s['mission_duration_max']]) }}</p>
            @endif
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Avg credits / hour') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ $s['mission_credits_per_hour_avg'] ?? '—' }}</p>
            <p class="text-xs text-gc-muted mt-1">{{ __('Helper metric') }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Mining ops') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ $s['mine_count'] }}</p>
            @can(\App\Support\AdminPermission::MINES_MANAGE)
                <a href="{{ route('admin.mining-actions.index') }}" class="text-xs text-gc-accent hover:underline">{{ __('Manage mines') }}</a>
            @endcan
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Round pacing') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ $p['default_round_weeks'] }}w</p>
            <p class="text-xs text-gc-muted mt-1">{{ number_format($p['round_minutes']) }} {{ __('min / round') }}</p>
        </div>
    </div>

    @if (! empty($d['warnings']))
        <section class="gc-panel gc-panel-body mb-6 border-l-2 border-amber-500/60">
            <h2 class="gc-section-title text-amber-400/90">{{ __('Balance warnings') }}</h2>
            <ul class="text-sm text-gc-secondary list-disc list-inside space-y-1">
                @foreach ($d['warnings'] as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (($d['queues']['research_definitions'] ?? null) !== null)
        <section class="gc-panel gc-panel-body mb-6">
            <div class="flex flex-wrap justify-between gap-2 items-center mb-3">
                <h2 class="gc-section-title mb-0">{{ __('Timed queues') }}</h2>
                <a href="{{ route('admin.timed-queues.index') }}" class="gc-admin-btn text-xs">{{ __('Stuck queue items') }}</a>
            </div>
            <dl class="text-sm grid sm:grid-cols-3 gap-3 gc-data">
                <div><dt class="text-gc-muted">{{ __('Active research defs') }}</dt><dd>{{ $d['queues']['research_definitions'] }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Active ship defs') }}</dt><dd>{{ $d['queues']['ship_definitions'] }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Stuck active timers') }}</dt><dd>{{ $d['queues']['stuck_active'] }}</dd></div>
            </dl>
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-2 mb-6">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Round & pacing') }}</h2>
            <dl class="text-sm space-y-2 gc-data">
                @if ($p['active_round'])
                    <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Active round') }}</dt><dd>{{ $p['active_round']['name'] }} ({{ $p['active_round']['weeks'] }}w)</dd></div>
                @else
                    <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Active round') }}</dt><dd class="text-gc-muted">{{ __('None') }}</dd></div>
                @endif
                <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Post-mission cooldown') }}</dt><dd>{{ $p['post_mission_cooldown_min'] }} min</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Avg mission duration') }}</dt><dd>{{ $p['avg_mission_duration_min'] ?? '—' }} min</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Fastest missions / round (theoretical)') }}</dt><dd>{{ $p['theoretical_missions_per_round'] ?? '—' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Longest ship build') }}</dt><dd>{{ $p['longest_build_min'] ?? '—' }} min</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-gc-muted">{{ __('Longest ship research') }}</dt><dd>{{ $p['longest_research_min'] ?? '—' }} min</dd></div>
            </dl>
            @can(\App\Support\AdminPermission::ROUNDS_MANAGE)
                <a href="{{ route('admin.game-rounds.index') }}" class="inline-block mt-3 text-sm text-gc-accent hover:underline">{{ __('Edit rounds') }}</a>
            @endcan
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Global balance knobs') }}</h2>
            <p class="text-xs text-gc-muted mb-3">{{ __('Stored in game settings. Multipliers marked “planned” are not yet applied in gameplay code.') }}</p>
            <ul class="text-sm space-y-2 font-mono">
                @foreach ($d['globalBalance'] as $setting)
                    <li class="flex justify-between gap-2 border-b border-gc-border/50 pb-1">
                        <span class="text-gc-secondary truncate">{{ $setting['key'] }}</span>
                        <span class="text-gc-text gc-data">{{ is_bool($setting['value']) ? ($setting['value'] ? '1' : '0') : $setting['value'] }}</span>
                    </li>
                @endforeach
            </ul>
            @can(\App\Support\AdminPermission::SETTINGS_MANAGE)
                <a href="{{ route('admin.game-settings.index') }}" class="inline-block mt-3 text-sm text-gc-accent hover:underline">{{ __('Edit global settings') }}</a>
            @endcan
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-2 mb-6">
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Top missions — credits / hour (helper)'),
            'items' => $d['charts']['mission_credits_per_hour'],
            'unit' => 'CR/h',
        ])
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Top mines — output / hour (helper)'),
            'items' => $d['charts']['mine_output_per_hour'],
            'unit' => '/h',
        ])
    </div>

  <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="gc-section-title mb-0">{{ __('Missions overview') }}</h2>
            @can(\App\Support\AdminPermission::MISSIONS_MANAGE)
                <a href="{{ route('admin.missions.index') }}" class="text-sm text-gc-accent hover:underline">{{ __('All missions') }}</a>
            @endcan
        </div>
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Risk') }}</th>
                    <th>{{ __('Duration') }}</th>
                    <th>{{ __('Band') }}</th>
                    <th>{{ __('Credits') }}</th>
                    <th>{{ __('CR / h') }}</th>
                    <th>{{ __('Res / h') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($d['missions'] as $row)
                    <tr @class(['opacity-50' => ! $row['is_active']])>
                        <td>{{ $row['title'] }}</td>
                        <td>{{ $row['risk'] }}</td>
                        <td class="gc-data">{{ $row['duration_minutes'] }}m</td>
                        <td><span class="gc-badge gc-badge--ready text-[10px]">{{ $row['duration_band'] }}</span></td>
                        <td class="gc-data">{{ $row['reward_credits'] }}</td>
                        <td class="gc-data text-gc-accent">{{ $row['credits_per_hour'] ?? '—' }}</td>
                        <td class="gc-data">{{ $row['resources_per_hour'] ?? '—' }}</td>
                        <td class="text-right">
                            @can(\App\Support\AdminPermission::MISSIONS_MANAGE)
                                <a href="{{ $row['edit_url'] }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-gc-muted py-4">{{ __('No missions match filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="gc-panel gc-panel-body mb-6 overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Mines overview') }}</h2>
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Key') }}</th>
                    <th>{{ __('Output') }}</th>
                    <th>{{ __('Cooldown') }}</th>
                    <th>{{ __('Build') }}</th>
                    <th>{{ __('Research') }}</th>
                    <th>{{ __('Upgrade') }}</th>
                    <th>{{ __('Out / h') }}</th>
                    <th>{{ __('Cost Σ') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($d['mines'] as $row)
                    <tr @class(['opacity-50' => ! $row['is_active']])>
                        <td class="font-mono text-xs">{{ $row['key'] }}</td>
                        <td class="gc-data">{{ $row['production_amount'] }} {{ $row['resource_output_type'] }}</td>
                        <td class="gc-data">{{ $row['cooldown_minutes'] }}m</td>
                        <td class="gc-data">{{ $row['build_duration_minutes'] }}m</td>
                        <td class="gc-data">{{ $row['research_duration_minutes'] }}m</td>
                        <td class="gc-data">{{ $row['upgrade_duration_minutes'] }}m</td>
                        <td class="gc-data text-gc-accent">{{ $row['output_per_hour'] ?? '—' }}</td>
                        <td class="gc-data">{{ $row['costs_total'] }}</td>
                        <td class="text-right">
                            @can(\App\Support\AdminPermission::MINES_MANAGE)
                                <a href="{{ $row['edit_url'] }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-gc-muted py-4">{{ __('No mining operations.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Ship templates — build & research times') }}</h2>
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Class') }}</th>
                    <th>{{ __('Build') }}</th>
                    <th>{{ __('Research') }}</th>
                    <th>{{ __('Repair CR') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($d['ships'] as $row)
                    <tr @class(['opacity-50' => ! $row['is_active']])>
                        <td>{{ $row['name'] }}</td>
                        <td class="font-mono text-xs">{{ $row['ship_class'] }}</td>
                        <td class="gc-data">{{ $row['build_duration_minutes'] }}m <span class="text-gc-muted text-[10px]">({{ $row['build_band'] }})</span></td>
                        <td class="gc-data">{{ $row['research_duration_minutes'] }}m <span class="text-gc-muted text-[10px]">({{ $row['research_band'] }})</span></td>
                        <td class="gc-data">{{ $row['repair_cost_credits'] }}</td>
                        <td class="text-right">
                            @can(\App\Support\AdminPermission::SHIPS_MANAGE)
                                <a href="{{ $row['edit_url'] }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-gc-muted py-4">{{ __('No ship templates.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin-layout>
