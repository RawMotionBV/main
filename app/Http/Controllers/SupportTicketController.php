<?php

namespace App\Http\Controllers;

use App\Models\GameRound;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketCatalog;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        return view('support.index', [
            'tickets' => SupportTicket::query()
                ->where('user_id', $request->user()->id)
                ->with('gameRound:id,name')
                ->orderByDesc('created_at')
                ->paginate(12),
        ]);
    }

    public function create(Request $request): View
    {
        return view('support.create', [
            'types' => SupportTicketCatalog::types(),
            'categories' => SupportTicketCatalog::categories(),
            'priorities' => SupportTicketCatalog::priorities(),
            'gameAreas' => SupportTicketCatalog::gameAreas(),
            'activeRound' => Schema::hasTable('game_rounds') ? GameRound::active() : null,
            'prefillType' => $request->string('type')->toString(),
            'prefillCategory' => $request->string('category')->toString(),
        ]);
    }

    public function store(Request $request, SupportTicketService $tickets): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::types())],
            'category' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::categories())],
            'priority' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::priorities())],
            'game_area' => ['nullable', 'string', 'in:'.implode(',', SupportTicketCatalog::gameAreas())],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:12', 'max:5000'],
        ]);

        $ticket = $tickets->createFromPlayer($request->user(), $data);

        return redirect()
            ->route('support.index')
            ->with('status', __('Ticket #:id submitted successfully.', ['id' => $ticket->id]));
    }
}
