<?php

namespace App\Http\Controllers;

use App\Services\MiningService;
use App\Services\PlayerProgressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MiningController extends Controller
{
    public function execute(
        Request $request,
        string $action,
        MiningService $miningService,
        PlayerProgressionService $progressionService,
    ): RedirectResponse {
        try {
            $miningService->execute($request->user(), $action);
            $progressionService->awardMiningExperience($request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Mining operation completed.'));
    }
}
