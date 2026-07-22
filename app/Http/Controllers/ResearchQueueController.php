<?php

namespace App\Http\Controllers;

use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Services\Queues\TimedQueueCatalogService;
use App\Services\Queues\TimedQueueService;
use App\Services\Tasks\GameTaskManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResearchQueueController extends Controller
{
    public function index(Request $request, GameTaskManager $gameTaskManager, TimedQueueService $timedQueueService, TimedQueueCatalogService $catalog): View
    {
        $user = $request->user();
        $gameTaskManager->syncForUser($user);

        return view('queues.research', [
            'panel' => $timedQueueService->panelForUser($user, TimedQueueType::Research),
            'options' => $catalog->researchOptionsFor($user),
            'playerResource' => $user->playerResource,
        ]);
    }

    public function store(Request $request, TimedQueueService $timedQueueService): RedirectResponse
    {
        $data = $request->validate([
            'research_definition_id' => ['required', 'integer', 'exists:research_definitions,id'],
        ]);

        try {
            $item = $timedQueueService->enqueueResearch($user = $request->user(), (int) $data['research_definition_id']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $message = $item->status === \App\Enums\TimedQueueStatus::Active
            ? __('Research started.')
            : __('Research added to queue.');

        return redirect()->route('research.index')->with('status', $message);
    }

    public function destroy(Request $request, TimedQueueItem $timedQueueItem, TimedQueueService $timedQueueService): RedirectResponse
    {
        try {
            $timedQueueService->cancel($request->user(), $timedQueueItem);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('research.index')->with('status', __('Queue item cancelled.'));
    }
}
