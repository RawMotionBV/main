<?php

namespace App\Http\Controllers;

use App\Models\Ship;
use App\Services\ShipRepairService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ShipController extends Controller
{
    public function repair(Request $request, Ship $ship, ShipRepairService $shipRepair): RedirectResponse
    {
        try {
            $shipRepair->repair($request->user(), $ship);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with(
            'status',
            __(':name has been repaired and is ready for deployment.', ['name' => $ship->name]),
        );
    }
}
