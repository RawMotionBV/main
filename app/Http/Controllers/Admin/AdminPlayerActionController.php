<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use App\Models\User;
use App\Services\Admin\AdminPlayerDevService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminPlayerActionController extends Controller
{
    public function grantResources(Request $request, User $user, AdminPlayerDevService $devService): RedirectResponse
    {
        $data = $request->validate([
            'credits' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'iron' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'crystal' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'gas' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $amounts = array_map(fn ($v) => (int) ($v ?? 0), $data);

        if (array_sum($amounts) === 0) {
            return back()->withErrors(['admin' => __('Enter at least one resource amount to grant.')]);
        }

        $devService->grantResources($user, $request->user(), $amounts);

        return back()->with('status', __('Resources granted to :name.', ['name' => $user->name]));
    }

    public function resetResources(Request $request, User $user, AdminPlayerDevService $devService): RedirectResponse
    {
        $devService->resetResources($user, $request->user());

        return back()->with('status', __('Resources reset for :name.', ['name' => $user->name]));
    }

    public function repairShips(Request $request, User $user, AdminPlayerDevService $devService): RedirectResponse
    {
        $devService->repairAllShips($user, $request->user());

        return back()->with('status', __('All ships repaired for :name.', ['name' => $user->name]));
    }

    public function clearMissions(Request $request, User $user, AdminPlayerDevService $devService): RedirectResponse
    {
        $devService->clearActiveMissionRuns($user, $request->user());

        return back()->with('status', __('Active missions cleared for :name.', ['name' => $user->name]));
    }

    public function moveSector(Request $request, User $user, AdminPlayerDevService $devService): RedirectResponse
    {
        $data = $request->validate([
            'sector_id' => ['required', 'exists:sectors,id'],
        ]);

        $sector = Sector::query()->findOrFail($data['sector_id']);

        try {
            $devService->moveToSector($user, $request->user(), $sector);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Moved :name to :sector.', ['name' => $user->name, 'sector' => $sector->name]));
    }
}
