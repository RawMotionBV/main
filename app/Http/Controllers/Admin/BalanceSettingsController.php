<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Balance\GameBalanceService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalanceSettingsController extends Controller
{
    public function index(GameBalanceService $gameBalance): View
    {
        $gameBalance->ensureDefaults();

        $catalog = $gameBalance->defaultCatalog();
        $values = [];
        foreach (array_keys($catalog) as $key) {
            $values[$key] = $gameBalance->get($key, $catalog[$key]);
        }

        $groups = [
            'combat' => [],
            'loot' => [],
            'economy' => [],
        ];

        foreach ($values as $key => $value) {
            $prefix = explode('.', $key)[0];
            if (! isset($groups[$prefix])) {
                $groups[$prefix] = [];
            }
            $groups[$prefix][$key] = $value;
        }

        return view('admin.balance-settings.index', [
            'groups' => $groups,
        ]);
    }

    public function update(Request $request, GameBalanceService $gameBalance): RedirectResponse
    {
        $this->authorize(AdminPermission::BALANCE_MANAGE);

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        foreach ($data['settings'] as $key => $raw) {
            if (! is_string($key) || ! str_contains($key, '.')) {
                continue;
            }

            $value = $this->castSettingValue($key, $raw);
            $gameBalance->set($key, ['v' => $value], $request->user()?->id);
        }

        return back()->with('status', __('Balance settings saved.'));
    }

    private function castSettingValue(string $key, mixed $raw): mixed
    {
        if ($key === 'loot.enabled_resources') {
            if (is_array($raw)) {
                return array_values(array_filter($raw));
            }

            return array_values(array_filter(array_map('trim', explode(',', (string) $raw))));
        }

        if (is_string($raw) && is_numeric($raw)) {
            return str_contains($raw, '.') ? (float) $raw : (int) $raw;
        }

        return $raw;
    }
}
