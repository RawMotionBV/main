<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminSimulationSnapshot;
use App\Services\Admin\AdminAudit;
use App\Services\AdminSimulation\EconomySimulationEngine;
use App\Services\AdminSimulation\SimulationDataCatalog;
use App\Services\AdminSimulation\SimulationInput;
use App\Services\AdminSimulation\SimulationPresets;
use App\Support\AdminPermission;
use App\Support\GalacticSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SimulationController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::SIMULATION_RUN);

        $presetKey = $request->string('load_preset')->toString();
        $defaults = $request->old() ?: [];
        if ($presetKey !== '' && isset(SimulationPresets::all()[$presetKey])) {
            $defaults = SimulationPresets::mergeIntoRequest($presetKey, $defaults);
        }

        return view('admin.simulation.index', [
            'presets' => SimulationPresets::all(),
            'missions' => SimulationDataCatalog::missions(),
            'mines' => SimulationDataCatalog::mines(),
            'defaults' => array_merge([
                'horizon_minutes' => EconomySimulationEngine::HORIZON_28_DAYS,
                'mine_key' => SimulationDataCatalog::defaultMineKey(),
                'mission_reward_multiplier' => GalacticSettings::get('balance.mission_reward_multiplier', 1),
                'mine_output_multiplier' => GalacticSettings::get('balance.mine_output_multiplier', 1),
                'mine_cooldown_multiplier' => GalacticSettings::get('balance.mine_cooldown_multiplier', 1),
                'build_speed_multiplier' => GalacticSettings::get('balance.build_speed_multiplier', 1),
                'research_speed_multiplier' => GalacticSettings::get('balance.research_speed_multiplier', 1),
                'mining_focus_bonus_percent' => GalacticSettings::get('sectors.mining_focus_bonus_percent', 0),
                'round_weeks' => SimulationDataCatalog::roundWeeks(),
            ], $defaults),
            'saved' => AdminSimulationSnapshot::query()
                ->where('user_id', $request->user()->id)
                ->orderByDesc('updated_at')
                ->limit(8)
                ->get(),
            'lastResult' => session('simulation_result'),
            'compareResult' => session('simulation_compare'),
        ]);
    }

    public function run(Request $request, EconomySimulationEngine $engine): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::SIMULATION_RUN);

        $data = $request->validate([
            'preset' => ['nullable', 'string'],
            'horizon_minutes' => ['required', 'integer', 'min:60', 'max:525600'],
            'credits' => ['nullable', 'integer', 'min:0'],
            'iron' => ['nullable', 'integer', 'min:0'],
            'crystal' => ['nullable', 'integer', 'min:0'],
            'gas' => ['nullable', 'integer', 'min:0'],
            'commander_level' => ['required', 'integer', 'min:1', 'max:99'],
            'mission_time_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'mining_time_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'mission_id' => ['nullable', 'integer', 'exists:missions,id'],
            'mine_key' => ['required', 'string'],
            'mission_reward_multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'mine_output_multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'mine_cooldown_multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'build_speed_multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'research_speed_multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'mining_focus_bonus_percent' => ['nullable', 'integer', 'min:0', 'max:200'],
            'ship_build_duration_minutes' => ['required', 'integer', 'min:1'],
            'missions_assume_success' => ['nullable', 'boolean'],
            'compare_baseline' => ['nullable', 'boolean'],
            'save_name' => ['nullable', 'string', 'max:120'],
        ]);

        $input = SimulationInput::fromArray($data);
        $result = $engine->run($input);

        $compare = null;
        if ($request->boolean('compare_baseline')) {
            $baselineData = SimulationPresets::mergeIntoRequest('round_baseline', [
                'mission_reward_multiplier' => 1,
                'mine_output_multiplier' => 1,
                'mine_cooldown_multiplier' => 1,
                'horizon_minutes' => $input->horizonMinutes,
            ]);
            $compare = $engine->run(SimulationInput::fromArray($baselineData));
        }

        if (! empty($data['save_name'])) {
            AdminSimulationSnapshot::query()->updateOrCreate(
                [
                    'user_id' => $request->user()->id,
                    'name' => $data['save_name'],
                ],
                [
                    'config' => $data,
                    'results' => $result,
                ],
            );
        }

        AdminAudit::log(
            $request->user(),
            'simulation.run',
            __('Ran economy simulation (:preset, :days d horizon)', [
                'preset' => $input->presetKey,
                'days' => round($input->horizonMinutes / 1440, 1),
            ]),
            'simulation',
            ['horizon_minutes' => $input->horizonMinutes, 'preset' => $input->presetKey],
        );

        return redirect()
            ->route('admin.simulation.index')
            ->with('simulation_result', $result)
            ->with('simulation_compare', $compare)
            ->withInput();
    }

    public function load(AdminSimulationSnapshot $snapshot): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::SIMULATION_RUN);
        abort_unless($snapshot->user_id === auth()->id(), 403);

        return redirect()
            ->route('admin.simulation.index')
            ->withInput($snapshot->config)
            ->with('simulation_result', $snapshot->results);
    }
}
