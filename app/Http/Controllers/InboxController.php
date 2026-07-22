<?php

namespace App\Http\Controllers;

use App\Models\CombatUrgentAlert;
use App\Models\PlayerMessage;
use App\Services\Combat\CombatNotificationService;
use App\Services\Messaging\InboxMessageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $query = PlayerMessage::query()
            ->where('user_id', $request->user()->id)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('created_at');

        $tab = $request->string('tab')->toString();
        if ($tab === 'battle' || $request->string('category')->toString() === CombatNotificationService::BATTLE_INBOX_CATEGORY) {
            $query->where('category', CombatNotificationService::BATTLE_INBOX_CATEGORY);
            $tab = 'battle';
        } elseif ($request->string('category')->toString() !== '') {
            $query->where('category', $request->string('category')->toString());
        }

        $unreadBattleCount = app(CombatNotificationService::class)->unreadBattleCount($request->user());

        return view('inbox.index', [
            'messages' => $query->paginate(15)->withQueryString(),
            'selectedCategory' => $request->string('category')->toString(),
            'activeTab' => $tab !== '' ? $tab : 'all',
            'unreadBattleCount' => $unreadBattleCount,
        ]);
    }

    public function show(Request $request, PlayerMessage $playerMessage, InboxMessageService $inbox): View
    {
        $this->authorize('view', $playerMessage);
        $inbox->markRead($playerMessage);

        return view('inbox.show', [
            'message' => $playerMessage->fresh(['campaign', 'gameRound', 'supportTicket', 'battle', 'battleLog']),
        ]);
    }

    public function markRead(Request $request, PlayerMessage $playerMessage, InboxMessageService $inbox): RedirectResponse
    {
        $this->authorize('update', $playerMessage);
        $inbox->markRead($playerMessage);

        return back()->with('status', __('Message marked as read.'));
    }

    public function markAllBattleRead(Request $request, CombatNotificationService $combatNotifications): RedirectResponse
    {
        $count = $combatNotifications->markAllBattleReportsRead($request->user());

        return redirect()
            ->route('inbox.index', ['tab' => 'battle'])
            ->with('status', __('Marked :count battle reports as read.', ['count' => $count]));
    }

    public function unreadCount(Request $request, CombatNotificationService $combatNotifications): JsonResponse
    {
        return response()->json([
            'unread_inbox' => $request->user()->playerMessages()->whereNull('read_at')->count(),
            'unread_battle' => $combatNotifications->unreadBattleCount($request->user()),
        ]);
    }

    public function dismissCombatAlert(Request $request, CombatUrgentAlert $combatUrgentAlert, CombatNotificationService $combatNotifications): RedirectResponse
    {
        abort_unless($combatUrgentAlert->user_id === $request->user()->id, 404);
        $combatNotifications->dismissUrgentAlert($combatUrgentAlert);

        return back();
    }
}
