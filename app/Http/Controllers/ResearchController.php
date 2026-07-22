<?php

namespace App\Http\Controllers;

use App\Services\Research\ResearchPageService;
use App\Services\Research\ResearchQueuePresenterService;
use App\Services\Tasks\GameTaskManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResearchController extends Controller
{
    public function index(
        Request $request,
        ResearchPageService $researchPage,
        ResearchQueuePresenterService $researchQueue,
        GameTaskManager $gameTaskManager,
    ): View {
        $user = $request->user();
        $gameTaskManager->syncForUser($user);

        return view('research.index', [
            'categoryBlocks' => $researchPage->categoryBlocksFor($user),
            'researchQueue' => $researchQueue->present($user),
            'playerResource' => $user->playerResource,
        ]);
    }

    public function redirectFromLegacyQueue(): RedirectResponse
    {
        return redirect()->route('research.index');
    }
}
