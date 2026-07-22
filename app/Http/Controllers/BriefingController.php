<?php

namespace App\Http\Controllers;

use App\Models\PlayerWorldEvent;
use App\Services\WorldEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BriefingController extends Controller
{
    public function read(Request $request, PlayerWorldEvent $playerWorldEvent, WorldEventService $worldEventService): RedirectResponse
    {
        try {
            $worldEventService->markRead($request->user(), $playerWorldEvent);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Briefing archived.'));
    }

    public function choose(Request $request, PlayerWorldEvent $playerWorldEvent, WorldEventService $worldEventService): RedirectResponse
    {
        try {
            $worldEventService->resolveChoice(
                $request->user(),
                $playerWorldEvent,
                $request->validate(['choice' => ['required', 'string']])['choice'],
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Command decision recorded.'));
    }
}
