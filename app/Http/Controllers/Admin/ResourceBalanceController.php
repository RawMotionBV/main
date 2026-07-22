<?php

namespace App\Http\Controllers\Admin;

use App\Services\Balance\GameBalanceService;
use App\Services\Economy\ResourceBalanceCatalog;
use App\Support\AdminPermission;
use App\Support\ResourceMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResourceBalanceController extends AdminController
{
    public function index(ResourceBalanceCatalog $catalog): View
    {
        $this->authorizeAdmin(AdminPermission::ECONOMY_MANAGE);

        return view('admin.economy.index', [
            'resourceKeys' => ResourceMap::keys(),
            'labels' => ResourceMap::labels(),
            'rates' => $catalog->baseRatesPerHour(),
            'caps' => $catalog->baseCaps(),
        ]);
    }

    public function update(Request $request, GameBalanceService $balance): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::ECONOMY_MANAGE);

        $data = $request->validate([
            'rates' => ['required', 'array'],
            'caps' => ['required', 'array'],
        ]);

        $rates = [];
        $caps = [];

        foreach (ResourceMap::keys() as $resourceKey) {
            $rates[$resourceKey] = max(0, (float) ($data['rates'][$resourceKey] ?? 0));
            $caps[$resourceKey] = max(0, (int) ($data['caps'][$resourceKey] ?? 0));
        }

        $balance->set(ResourceBalanceCatalog::RATES_KEY, ['v' => $rates], $request->user()?->id);
        $balance->set(ResourceBalanceCatalog::CAPS_KEY, ['v' => $caps], $request->user()?->id);

        return back()->with('status', __('Resource economy settings saved.'));
    }
}
