<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Economy simulation (sandbox)')])
    </x-slot>

    <p class="text-xs text-amber-400/90 mb-4 max-w-3xl border border-amber-500/30 rounded px-3 py-2 bg-amber-500/5">
        {{ __('Simulation / analysis only. No player accounts or live game state are modified. Results are estimates based on the assumptions below.') }}
    </p>

    <div class="flex flex-wrap gap-2 mb-6">
        @foreach ($presets as $key => $preset)
            <a href="{{ route('admin.simulation.index', ['load_preset' => $key]) }}" class="gc-admin-btn text-xs">{{ $preset['label'] ?? $key }}</a>
        @endforeach
        <a href="{{ route('admin.balance.index') }}" class="gc-admin-btn text-xs">{{ __('Balance dashboard') }}</a>
    </div>

    <form method="POST" action="{{ route('admin.simulation.run') }}" class="gc-panel gc-panel-body mb-8 space-y-6 max-w-4xl">
        @csrf

        <div class="grid md:grid-cols-2 gap-4">
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Horizon (minutes)') }}</span>
                <input type="number" name="horizon_minutes" value="{{ old('horizon_minutes', $defaults['horizon_minutes']) }}" class="gc-admin-input w-full mt-1">
                <span class="text-xs text-gc-muted">{{ __('1440 = 1d, 10080 = 7d, 40320 = 28d (4-week round)') }}</span>
            </label>
            <label class="block text-sm">
                <span class="gc-label-tactical">{{ __('Commander level') }}</span>
                <input type="number" name="commander_level" value="{{ old('commander_level', $defaults['commander_level'] ?? 1) }}" class="gc-admin-input w-full mt-1" min="1">
            </label>
        </div>

        <fieldset class="grid md:grid-cols-4 gap-3 text-sm">
            <legend class="gc-label-tactical mb-2 w-full">{{ __('Starting resources') }}</legend>
            @foreach (['credits', 'iron', 'crystal', 'gas'] as $res)
                <label>{{ strtoupper($res) }}
                    <input type="number" name="{{ $res }}" value="{{ old($res, $defaults[$res] ?? 0) }}" class="gc-admin-input w-full mt-1" min="0">
                </label>
            @endforeach
        </fieldset>

        <div class="grid md:grid-cols-2 gap-4">
            <label class="text-sm">{{ __('Mission time %') }}
                <input type="number" name="mission_time_percent" value="{{ old('mission_time_percent', $defaults['mission_time_percent'] ?? 50) }}" class="gc-admin-input w-full mt-1" min="0" max="100">
            </label>
            <label class="text-sm">{{ __('Mining time %') }}
                <input type="number" name="mining_time_percent" value="{{ old('mining_time_percent', $defaults['mining_time_percent'] ?? 50) }}" class="gc-admin-input w-full mt-1" min="0" max="100">
            </label>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <label class="text-sm">{{ __('Mission') }}
                <select name="mission_id" class="gc-admin-input w-full mt-1">
                    <option value="">{{ __('Active pool average') }}</option>
                    @foreach ($missions as $m)
                        <option value="{{ $m['id'] }}" @selected(old('mission_id', $defaults['mission_id'] ?? '') == $m['id'])>{{ $m['title'] }} ({{ $m['duration_minutes'] }}m)</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">{{ __('Mining operation') }}
                <select name="mine_key" class="gc-admin-input w-full mt-1">
                    @foreach ($mines as $key => $mine)
                        <option value="{{ $key }}" @selected(old('mine_key', $defaults['mine_key']) === $key)>{{ $mine['title'] }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <fieldset class="grid md:grid-cols-3 gap-3 text-sm">
            <legend class="gc-label-tactical mb-2 w-full">{{ __('Multipliers (what-if)') }}</legend>
            <label>{{ __('Mission rewards') }}<input type="number" step="0.05" name="mission_reward_multiplier" value="{{ old('mission_reward_multiplier', $defaults['mission_reward_multiplier']) }}" class="gc-admin-input w-full mt-1"></label>
            <label>{{ __('Mine output') }}<input type="number" step="0.05" name="mine_output_multiplier" value="{{ old('mine_output_multiplier', $defaults['mine_output_multiplier']) }}" class="gc-admin-input w-full mt-1"></label>
            <label>{{ __('Mine cooldown (÷)') }}<input type="number" step="0.05" name="mine_cooldown_multiplier" value="{{ old('mine_cooldown_multiplier', $defaults['mine_cooldown_multiplier']) }}" class="gc-admin-input w-full mt-1"></label>
            <label>{{ __('Build speed (÷ duration)') }}<input type="number" step="0.05" name="build_speed_multiplier" value="{{ old('build_speed_multiplier', $defaults['build_speed_multiplier']) }}" class="gc-admin-input w-full mt-1"></label>
            <label>{{ __('Research speed') }}<input type="number" step="0.05" name="research_speed_multiplier" value="{{ old('research_speed_multiplier', $defaults['research_speed_multiplier']) }}" class="gc-admin-input w-full mt-1"></label>
            <label>{{ __('Mining focus bonus %') }}<input type="number" name="mining_focus_bonus_percent" value="{{ old('mining_focus_bonus_percent', $defaults['mining_focus_bonus_percent']) }}" class="gc-admin-input w-full mt-1"></label>
        </fieldset>

        <label class="text-sm block">{{ __('Ship build duration (minutes, baseline)') }}
            <input type="number" name="ship_build_duration_minutes" value="{{ old('ship_build_duration_minutes', $defaults['ship_build_duration_minutes'] ?? 120) }}" class="gc-admin-input w-full mt-1 max-w-xs">
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="missions_assume_success" value="1" @checked(old('missions_assume_success', true))>
            {{ __('Assume mission success (optimistic XP/rewards)') }}
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="compare_baseline" value="1" @checked(old('compare_baseline'))>
            {{ __('Compare with “4-week round baseline” preset side by side') }}
        </label>

        <label class="text-sm block">{{ __('Save scenario as (optional)') }}
            <input type="text" name="save_name" value="{{ old('save_name') }}" class="gc-admin-input w-full mt-1 max-w-md" placeholder="{{ __('Fast mines test') }}">
        </label>

        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Run simulation') }}</button>
    </form>

    @if ($saved->isNotEmpty())
        <section class="gc-panel gc-panel-body mb-8 max-w-4xl">
            <h2 class="gc-section-title">{{ __('Saved scenarios') }}</h2>
            <ul class="text-sm space-y-1">
                @foreach ($saved as $snap)
                    <li>
                        <a href="{{ route('admin.simulation.load', $snap) }}" class="text-gc-accent hover:underline">{{ $snap->name }}</a>
                        <span class="text-gc-muted text-xs">· {{ $snap->updated_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($lastResult)
        @include('admin.simulation.partials.results', ['result' => $lastResult, 'title' => __('Your scenario')])
    @endif

    @if ($compareResult)
        @include('admin.simulation.partials.results', ['result' => $compareResult, 'title' => __('Baseline comparison')])
    @endif
</x-admin-layout>
