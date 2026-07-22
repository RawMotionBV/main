@php
    $horizons = $result['horizons'] ?? [];
@endphp
<section class="gc-panel gc-panel-body mb-8 max-w-5xl">
    <h2 class="gc-section-title">{{ $title }}</h2>

    <h3 class="text-sm font-tactical text-gc-accent mt-4 mb-2">{{ __('Assumptions') }}</h3>
    <ul class="text-xs text-gc-muted list-disc list-inside space-y-1 mb-4">
        @foreach ($result['assumptions'] ?? [] as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>

    <div class="overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Horizon') }}</th>
                    <th>{{ __('Credits') }}</th>
                    <th>{{ __('Iron') }}</th>
                    <th>{{ __('Crystal') }}</th>
                    <th>{{ __('Gas') }}</th>
                    <th>{{ __('Mission runs') }}</th>
                    <th>{{ __('Mining runs') }}</th>
                    <th>{{ __('Lvl est.') }}</th>
                    <th>{{ __('Builds est.') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($horizons as $label => $row)
                    <tr>
                        <td class="font-mono text-xs">{{ str_replace('_', ' ', $label) }} <span class="text-gc-muted">({{ $row['horizon_days'] }}d)</span></td>
                        @foreach (['credits', 'iron', 'crystal', 'gas'] as $res)
                            <td class="gc-data">{{ number_format($row['ending_resources'][$res] ?? 0) }}</td>
                        @endforeach
                        <td class="gc-data">{{ $row['mission_income']['runs'] ?? 0 }}</td>
                        <td class="gc-data">{{ $row['mining_income']['runs'] ?? 0 }}</td>
                        <td class="gc-data">{{ $row['commander_level_end_est'] ?? '—' }}</td>
                        <td class="gc-data">{{ $row['build_completions_est'] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @php $primary = $horizons['28_days'] ?? $horizons['7_days'] ?? reset($horizons); @endphp
    @if ($primary)
        <div class="grid md:grid-cols-2 gap-6 mt-6">
            <div>
                <h3 class="gc-label-tactical mb-2">{{ __('Income breakdown (credits, primary horizon)') }}</h3>
                @php
                    $mCr = $primary['mission_income']['credits'] ?? 0;
                    $nCr = $primary['mining_income']['credits'] ?? 0;
                    $sum = max(1, $mCr + $nCr);
                @endphp
                <ul class="space-y-2 text-sm">
                    <li>
                        <span class="text-gc-muted">{{ __('Missions') }} {{ round($mCr / $sum * 100, 1) }}%</span>
                        <div class="gc-balance-bar-track mt-1"><div class="gc-balance-bar-fill" style="width: {{ round($mCr / $sum * 100, 1) }}%"></div></div>
                    </li>
                    <li>
                        <span class="text-gc-muted">{{ __('Mining') }} {{ round($nCr / $sum * 100, 1) }}%</span>
                        <div class="gc-balance-bar-track mt-1"><div class="gc-balance-bar-fill bg-gc-cyan/60" style="width: {{ round($nCr / $sum * 100, 1) }}%"></div></div>
                    </li>
                </ul>
            </div>
            <div class="text-xs text-gc-secondary space-y-1">
                <p>{{ __('Mission income: :c CR, :i Fe, :x Cr, :g Ga', [
                    'c' => $primary['mission_income']['credits'] ?? 0,
                    'i' => $primary['mission_income']['iron'] ?? 0,
                    'x' => $primary['mission_income']['crystal'] ?? 0,
                    'g' => $primary['mission_income']['gas'] ?? 0,
                ]) }}</p>
                <p>{{ __('Mining income: :c CR, :i Fe, :x Cr, :g Ga', [
                    'c' => $primary['mining_income']['credits'] ?? 0,
                    'i' => $primary['mining_income']['iron'] ?? 0,
                    'x' => $primary['mining_income']['crystal'] ?? 0,
                    'g' => $primary['mining_income']['gas'] ?? 0,
                ]) }}</p>
                <p class="text-gc-muted pt-2">{{ __('Default round length: :w weeks (:m min).', ['w' => \App\Services\AdminSimulation\SimulationDataCatalog::roundWeeks(), 'm' => number_format(\App\Services\AdminSimulation\EconomySimulationEngine::HORIZON_28_DAYS)]) }}</p>
            </div>
        </div>
    @endif

    <p class="text-xs text-gc-muted mt-4">
        @can(\App\Support\AdminPermission::MISSIONS_MANAGE)
            <a href="{{ route('admin.missions.index') }}" class="text-gc-accent hover:underline">{{ __('Edit missions') }}</a> ·
        @endcan
        @can(\App\Support\AdminPermission::MINES_MANAGE)
            <a href="{{ route('admin.mining-actions.index') }}" class="text-gc-accent hover:underline">{{ __('Edit mines') }}</a> ·
        @endcan
        @can(\App\Support\AdminPermission::SETTINGS_MANAGE)
            <a href="{{ route('admin.game-settings.index') }}" class="text-gc-accent hover:underline">{{ __('Global settings') }}</a>
        @endcan
    </p>
</section>
