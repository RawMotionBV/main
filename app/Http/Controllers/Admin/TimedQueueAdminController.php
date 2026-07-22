<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimedQueueItem;
use App\Services\Queues\TimedQueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimedQueueAdminController extends Controller
{
    public function index(TimedQueueService $timedQueueService): View
    {
        return view('admin.timed-queues.index', [
            'stuckItems' => $timedQueueService->stuckItems(),
        ]);
    }

    public function forceComplete(TimedQueueItem $timedQueueItem, TimedQueueService $timedQueueService): RedirectResponse
    {
        $timedQueueService->forceComplete($timedQueueItem);

        return back()->with('status', __('Queue item force-completed.'));
    }

    public function cancel(Request $request, TimedQueueItem $timedQueueItem, TimedQueueService $timedQueueService): RedirectResponse
    {
        $data = $request->validate([
            'refund' => ['nullable', 'boolean'],
        ]);

        $timedQueueService->adminCancel($timedQueueItem, (bool) ($data['refund'] ?? true));

        return back()->with('status', __('Queue item cancelled by admin.'));
    }
}
