<?php

namespace App\Http\Controllers;

use App\Services\Economy\ResourceProductionService;
use App\Services\Market\MarketRateService;
use App\Services\Market\MarketTradeService;
use App\Services\Economy\ResourceLedgerService;
use App\Support\ResourceMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function index(Request $request, MarketRateService $marketRateService, ResourceLedgerService $resourceLedgerService, ResourceProductionService $resourceProductionService): View
    {
        $user = $request->user();
        $ledger = $resourceLedgerService->sync($user);
        $resources = $marketRateService->resources();
        $preview = null;
        $storageCaps = $resourceProductionService->telemetryForUser($user)['caps'];

        if ($request->query->count() > 0) {
            $validated = Validator::make($request->query(), [
                'sold_resource' => ['required', 'string'],
                'sold_amount' => ['required', 'integer', 'min:1'],
                'received_resource' => ['required', 'string'],
            ])->validate();

            $preview = $marketRateService->preview(
                (string) $validated['sold_resource'],
                (int) $validated['sold_amount'],
                (string) $validated['received_resource'],
            );
        }

        return view('market.index', [
            'playerResource' => $ledger,
            'resources' => $resources,
            'resourceLabels' => $this->resourceLabels(),
            'preview' => $preview,
            'storageCaps' => $storageCaps,
            'recentTrades' => $user->marketTransactions()->latest('created_at')->limit(10)->get(),
        ]);
    }

    public function trade(Request $request, MarketTradeService $marketTradeService): RedirectResponse
    {
        $data = $request->validate([
            'sold_resource' => ['required', 'string'],
            'sold_amount' => ['required', 'integer', 'min:1'],
            'received_resource' => ['required', 'string'],
        ]);

        $marketTradeService->execute(
            $request->user(),
            (string) $data['sold_resource'],
            (int) $data['sold_amount'],
            (string) $data['received_resource'],
        );

        return redirect()
            ->route('market.index')
            ->with('status', __('Trade executed.'));
    }

    /**
     * @return array<string, string>
     */
    private function resourceLabels(): array
    {
        return ResourceMap::labels();
    }
}
