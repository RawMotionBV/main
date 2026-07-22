<?php

namespace App\Http\Controllers\Admin;

use App\Models\GameBalanceSettingRevision;
use App\Services\Balance\BalanceCatalog;
use App\Services\Balance\BalanceSimulationService;
use App\Services\Balance\GameBalanceService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalanceSettingsController extends AdminController
{
    public function index(GameBalanceService $gameBalance): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        return view('admin.balance-settings.index', [
            'groups' => $gameBalance->groupedValues(),
            'groupLabels' => $this->groupLabels(),
            'recentRevisions' => GameBalanceSettingRevision::query()
                ->with('changedBy')
                ->orderByDesc('id')
                ->limit(15)
                ->get(),
        ]);
    }

    public function update(Request $request, GameBalanceService $gameBalance, BalanceCatalog $catalog): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        foreach ($data['settings'] as $key => $raw) {
            if (! is_string($key) || ! $catalog->has($key)) {
                continue;
            }

            try {
                $value = $gameBalance->normalizeValue($key, $raw);
                $gameBalance->set($key, ['v' => $value], $request->user()?->id);
            } catch (\JsonException) {
                return back()
                    ->withErrors(['settings.'.$key => __('Invalid JSON for :key', ['key' => $key])])
                    ->withInput();
            }
        }

        return back()->with('status', __('Balance settings saved.'));
    }

    public function simulate(Request $request, BalanceSimulationService $simulation): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_MANAGE);

        $input = $request->validate([
            'attacker_power' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'defender_power' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'iterations' => ['nullable', 'integer', 'min:1', 'max:500'],
            'override_victory_ratio' => ['nullable', 'numeric', 'min:1', 'max:3'],
        ]);

        $overrides = [];
        if (isset($input['override_victory_ratio'])) {
            $overrides['war.fleet_strike.victory_ratio'] = (float) $input['override_victory_ratio'];
        }

        $result = null;
        if ($request->isMethod('post')) {
            $result = $simulation->simulateFleetStrike([
                'attacker_power' => (int) ($input['attacker_power'] ?? 500),
                'defender_power' => (int) ($input['defender_power'] ?? 400),
                'iterations' => (int) ($input['iterations'] ?? 50),
                'overrides' => $overrides !== [] ? $overrides : null,
            ]);
        }

        return view('admin.balance-settings.simulate', [
            'input' => $input,
            'result' => $result,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function groupLabels(): array
    {
        return [
            'assault_timing' => __('Assault timing'),
            'assault_loot' => __('Assault loot'),
            'economy' => __('Planet economy'),
            'market' => __('Market'),
            'encounters' => __('Sector encounters'),
            'fleet_strike' => __('Fleet strike'),
            'war_battle' => __('War scoring & rolls'),
            'travel' => __('Travel & return'),
            'fleet_support' => __('Reinforcement & interception'),
            'production' => __('Build & research multipliers'),
        ];
    }
}
