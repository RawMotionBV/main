<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use App\Models\MissionRun;
use App\Enums\MissionRunStatus;
use App\Services\MissionRunService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MissionController extends Controller
{
    public function start(Request $request, Mission $mission, MissionRunService $missionRunService): RedirectResponse
    {
        try {
            $missionRunService->start($request->user(), $mission);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with(
            'status',
            __('Mission “:title” started. Return when the timer elapses to resolve the outcome.', ['title' => $mission->title]),
        );
    }

    public function resolve(Request $request, MissionRun $missionRun, MissionRunService $missionRunService): RedirectResponse
    {
        try {
            $missionRunService->resolve($request->user(), $missionRun);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $missionRun->refresh();
        $missionRun->load('mission');

        if ($missionRun->status === MissionRunStatus::Completed) {
            return back()->with(
                'status',
                __('Mission “:title” completed successfully. Rewards have been added to your stockpile.', [
                    'title' => $missionRun->mission?->title ?? __('Mission'),
                ]),
            );
        }

        return back()->with(
            'status',
            __('Mission “:title” failed. Your forces withdrew without full rewards.', [
                'title' => $missionRun->mission?->title ?? __('Mission'),
            ]),
        );
    }
}
