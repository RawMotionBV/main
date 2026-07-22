<?php

namespace App\Services\Market;

use App\Models\GameRound;
use App\Models\MarketTransaction;
use App\Models\PlayerResource;
use App\Models\User;
use App\Services\Economy\ResourceProductionService;
use App\Services\Economy\ResourceLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketTradeService
{
    public function __construct(
        private MarketRateService $marketRateService,
        private ResourceLedgerService $resourceLedgerService,
        private ResourceProductionService $resourceProductionService,
    ) {}

    public function execute(User $user, string $soldResource, int $soldAmount, string $receivedResource): MarketTransaction
    {
        $preview = $this->marketRateService->preview($soldResource, $soldAmount, $receivedResource);

        return DB::transaction(function () use ($user, $preview): MarketTransaction {
            $this->resourceLedgerService->sync($user);

            /** @var PlayerResource $resources */
            $resources = PlayerResource::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $soldResource = $preview['sold_resource'];
            $receivedResource = $preview['received_resource'];
            $soldAmount = (int) $preview['sold_amount'];
            $quotedReceived = (int) $preview['received_amount'];

            if ((int) $resources->{$soldResource} < $soldAmount) {
                throw ValidationException::withMessages([
                    'sold_amount' => __('Insufficient :resource balance.', ['resource' => $soldResource]),
                ]);
            }

            $caps = $this->resourceProductionService->telemetryForUser($user, GameRound::active())['caps'];
            $currentReceived = (int) $resources->{$receivedResource};
            $availableSpace = max(0, (int) ($caps[$receivedResource] ?? PHP_INT_MAX) - $currentReceived);
            $finalReceived = min($quotedReceived, $availableSpace);

            if ($finalReceived <= 0) {
                throw ValidationException::withMessages([
                    'received_resource' => __('Trade would yield 0 usable :resource.', ['resource' => $receivedResource]),
                ]);
            }

            $resources->{$soldResource} = max(0, (int) $resources->{$soldResource} - $soldAmount);
            $resources->{$receivedResource} = $currentReceived + $finalReceived;
            $resources->save();

            return MarketTransaction::query()->create([
                'user_id' => $user->id,
                'game_round_id' => GameRound::active()?->id,
                'sold_resource' => $soldResource,
                'sold_amount' => $soldAmount,
                'received_resource' => $receivedResource,
                'received_amount' => $finalReceived,
                'rate_snapshot_json' => [
                    ...$preview,
                    'quoted_received_amount' => $quotedReceived,
                    'applied_received_amount' => $finalReceived,
                    'storage_caps' => $caps,
                ],
            ]);
        });
    }
}
