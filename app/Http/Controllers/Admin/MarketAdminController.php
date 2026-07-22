<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketTransaction;
use App\Services\Balance\GameBalanceService;
use App\Services\Market\MarketRateService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketAdminController extends Controller
{
    public function index(GameBalanceService $gameBalance, MarketRateService $marketRateService): View
    {
        $this->authorize(AdminPermission::MARKET_MANAGE);
        $gameBalance->ensureDefaults();

        $resources = ['credits', 'iron', 'crystal', 'gas'];
        $baseValues = $marketRateService->baseValues();
        $enabledResources = $marketRateService->resources();
        $enabled = array_flip($enabledResources);
        $spreadPercent = $marketRateService->spreadPercent();

        $exchangePairs = [];
        foreach ($enabledResources as $fromResource) {
            foreach ($enabledResources as $toResource) {
                if ($fromResource === $toResource) {
                    continue;
                }

                $exchangePairs[] = $marketRateService->preview($fromResource, 1, $toResource);
            }
        }

        return view('admin.market.index', [
            'resources' => $resources,
            'baseValues' => $baseValues,
            'enabled' => $enabled,
            'spreadPercent' => $spreadPercent,
            'exchangePairs' => $exchangePairs,
            'transactions' => MarketTransaction::query()
                ->with('user:id,name', 'gameRound:id,name')
                ->latest('created_at')
                ->paginate(25),
        ]);
    }

    public function update(Request $request, GameBalanceService $gameBalance): RedirectResponse
    {
        $this->authorize(AdminPermission::MARKET_MANAGE);

        $data = $request->validate([
            'spread_percent' => ['required', 'numeric', 'min:0', 'max:95'],
            'base_values' => ['required', 'array'],
            'base_values.*' => ['required', 'numeric', 'gt:0'],
            'enabled_resources' => ['nullable', 'array'],
            'enabled_resources.*' => ['string'],
        ]);

        $resourceKeys = ['credits', 'iron', 'crystal', 'gas'];

        $baseValues = [];
        foreach ($resourceKeys as $resource) {
            $baseValues[$resource] = (float) ($data['base_values'][$resource] ?? 1);
        }

        $enabled = array_values(array_intersect(
            $resourceKeys,
            array_map('strval', $data['enabled_resources'] ?? [])
        ));

        $gameBalance->set('market.spread_percent', ['v' => (float) $data['spread_percent']], $request->user()?->id);
        $gameBalance->set('market.base_values', ['v' => $baseValues], $request->user()?->id);
        $gameBalance->set('market.enabled_resources', ['v' => $enabled], $request->user()?->id);
        return back()->with('status', __('Market settings saved.'));
    }
}
